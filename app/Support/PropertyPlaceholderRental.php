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
     * Heal leftover single-unit shells, then issue missing lease IDs on units.
     */
    public function backfillMissingRentals(): void
    {
        Property::query()
            ->where('unit_configuration', UnitConfiguration::Single)
            ->has('units', '>', 1)
            ->orderBy('id')
            ->get()
            ->each(fn (Property $property) => $this->collapsePlaceholderUnits($property));

        Unit::query()
            ->orderBy('id')
            ->get()
            ->each(function (Unit $unit): void {
                if (! Unit::isSequentialRentalId($unit->unit_custom_id)) {
                    $this->createForUnit($unit);
                }
            });
    }

    /**
     * Claim a sequential lease ID and persist an inactive lease for a property.
     */
    public function createForUnit(Unit $unit, ?ActiveRentalScope $scope = null): UnitLease
    {
        /** @var PropertyManager $workspace */
        $workspace = $unit->propertyManager()
            ->firstOrFail();

        if (! Unit::isSequentialRentalId($unit->unit_custom_id)) {
            $unit->forceFill([
                'unit_custom_id' => (string) $workspace->claimNextRentalId(),
            ])->save();
            $unit->refresh();
        } else {
            UnitLease::syncFromUnit($unit);
        }

        $lease = UnitLease::query()
            ->where('property_manager_id', $workspace->id)
            ->where('rental_id', $unit->unit_custom_id)
            ->firstOrFail();

        if ($scope && ! $scope->isEmpty()) {
            $scope->attachUnitLease($lease);
        }

        return $lease;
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
