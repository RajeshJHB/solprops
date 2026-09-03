<?php

namespace App\Support;

use App\Enums\UnitConfiguration;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\UnitLeaseDocument;
use Illuminate\Support\Facades\DB;

class PropertyPlaceholderRental
{
    /**
     * Heal duplicate single-unit shells, then create missing rental IDs so
     * buildings appear on rental-portfolio allocation.
     */
    public function backfillMissingRentals(): void
    {
        Property::query()
            ->where('unit_configuration', UnitConfiguration::Single)
            ->has('units', '>', 1)
            ->orderBy('id')
            ->get()
            ->each(fn (Property $property) => $this->collapsePlaceholderUnits($property));

        Property::query()
            ->whereDoesntHave('unitLeases')
            ->orderBy('id')
            ->get()
            ->each(fn (Property $property) => $this->createFor($property));
    }

    /**
     * Create an inactive rental ID for a newly created building so it appears on
     * rental-portfolio allocation. Optionally attach it to the creator's active portfolio.
     * Single-unit buildings reuse the existing unit when one is already present.
     */
    public function createFor(Property $property, ?ActiveRentalScope $scope = null): UnitLease
    {
        /** @var PropertyManager $workspace */
        $workspace = $property->propertyManager()
            ->firstOrFail();

        if ($property->unit_configuration === UnitConfiguration::Single) {
            $this->collapsePlaceholderUnits($property);

            $unit = $property->units()->orderBy('id')->first();

            if ($unit) {
                $lease = $this->ensureLeaseOnUnit($unit, $workspace);

                if ($scope && ! $scope->isEmpty()) {
                    $scope->attachUnitLease($lease);
                }

                return $lease;
            }

            $rentalId = (string) $workspace->claimNextRentalId();
            $buildingLabel = $property->building_nick_name ?: $property->building_name;

            $unit = Unit::query()->create([
                'property_manager_id' => $workspace->id,
                'property_id' => $property->id,
                'landlord_id' => null,
                'unit_name' => $buildingLabel,
                'unit_custom_id' => $rentalId,
                'rental_active' => false,
                'month_to_month' => false,
                'lease_deactivated' => false,
            ]);

            return $this->storeEmptyLease($workspace, $property, $rentalId, $unit->id, $scope);
        }

        $rentalId = (string) $workspace->claimNextRentalId();

        return $this->storeEmptyLease($workspace, $property, $rentalId, null, $scope);
    }

    /**
     * Fold auto-created empty shell units into the real unit on a single-unit building.
     */
    public function collapsePlaceholderUnits(Property $property): void
    {
        if ($property->unit_configuration !== UnitConfiguration::Single) {
            return;
        }

        DB::transaction(function () use ($property): void {
            $units = $property->units()->orderBy('id')->lockForUpdate()->get();

            if ($units->count() <= 1) {
                return;
            }

            $keeper = $units->first(
                fn (Unit $unit): bool => ! $this->isPlaceholderShell($unit)
            ) ?? $units->first();

            $extras = $units
                ->reject(fn (Unit $unit): bool => $unit->id === $keeper->id)
                ->filter(fn (Unit $unit): bool => $this->isPlaceholderShell($unit));

            foreach ($extras as $extra) {
                $this->mergePlaceholderInto($keeper, $extra);
            }
        });

        $property->unsetRelation('units');
    }

    private function ensureLeaseOnUnit(Unit $unit, PropertyManager $workspace): UnitLease
    {
        if (! Unit::isSequentialRentalId($unit->unit_custom_id)) {
            $unit->forceFill([
                'unit_custom_id' => (string) $workspace->claimNextRentalId(),
            ])->save();
            $unit->refresh();
        }

        $lease = UnitLease::query()
            ->where('property_manager_id', $workspace->id)
            ->where('rental_id', $unit->unit_custom_id)
            ->first();

        if ($lease) {
            if ((int) $lease->unit_id !== (int) $unit->id) {
                $lease->forceFill(['unit_id' => $unit->id])->save();
            }

            UnitLease::syncFromUnit($unit);

            return $lease->fresh();
        }

        UnitLease::syncFromUnit($unit);

        return UnitLease::query()
            ->where('property_manager_id', $workspace->id)
            ->where('rental_id', $unit->unit_custom_id)
            ->firstOrFail();
    }

    private function storeEmptyLease(
        PropertyManager $workspace,
        Property $property,
        string $rentalId,
        ?int $unitId,
        ?ActiveRentalScope $scope,
    ): UnitLease {
        $lease = UnitLease::query()->updateOrCreate(
            [
                'property_manager_id' => $workspace->id,
                'rental_id' => $rentalId,
            ],
            [
                'property_id' => $property->id,
                'unit_id' => $unitId,
                'landlord_id' => null,
                'landlord_bank_account_id' => null,
                'tenant_id' => null,
                'rental_active' => false,
                'lease_start_date' => null,
                'lease_end_date' => null,
                'month_to_month' => false,
                'month_to_month_start_date' => null,
                'lease_deactivated' => false,
                'lease_deactivated_on' => null,
                'lease_end_reason' => null,
            ],
        );

        if ($scope && ! $scope->isEmpty()) {
            $scope->attachUnitLease($lease);
        }

        return $lease;
    }

    private function mergePlaceholderInto(Unit $keeper, Unit $extra): void
    {
        $extraRentalId = $extra->unit_custom_id;
        $keeperNeedsId = ! Unit::isSequentialRentalId($keeper->unit_custom_id);

        UnitLeaseDocument::query()->where('unit_id', $extra->id)->update(['unit_id' => $keeper->id]);

        $extraLeases = UnitLease::query()->where('unit_id', $extra->id)->get();

        foreach ($extraLeases as $lease) {
            if ($keeperNeedsId || ! $this->isEmptyPlaceholderLease($lease)) {
                $lease->forceFill(['unit_id' => $keeper->id])->save();

                continue;
            }

            $lease->rentalPortfolios()->detach();
            $lease->delete();
        }

        $extra->forceFill(['unit_custom_id' => null])->saveQuietly();
        $extra->delete();

        if ($keeperNeedsId && Unit::isSequentialRentalId($extraRentalId)) {
            $keeper->forceFill(['unit_custom_id' => $extraRentalId])->save();
        } elseif (Unit::isSequentialRentalId($keeper->unit_custom_id)) {
            UnitLease::syncFromUnit($keeper->fresh());
        }
    }

    private function isPlaceholderShell(Unit $unit): bool
    {
        return $unit->landlord_id === null
            && $unit->tenant_id === null
            && ! filled($unit->unit_address);
    }

    private function isEmptyPlaceholderLease(UnitLease $lease): bool
    {
        return $lease->landlord_id === null
            && $lease->tenant_id === null
            && ! $lease->rental_active
            && ! $lease->lease_deactivated
            && $lease->lease_start_date === null
            && $lease->lease_end_date === null;
    }
}
