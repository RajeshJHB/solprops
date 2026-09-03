<?php

namespace App\Support;

use App\Enums\UnitConfiguration;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Support\Facades\DB;

class PropertyInventoryRemover
{
    /**
     * Remove a unit, keep its rental IDs as Deleted Prop, and delete the
     * property when it is single-unit or has no units left.
     */
    public function removeUnit(Unit $unit): bool
    {
        return DB::transaction(function () use ($unit): bool {
            $property = $unit->property()->firstOrFail();
            $deletesProperty = $property->unit_configuration === UnitConfiguration::Single
                || $property->units()->count() <= 1;

            if ($deletesProperty) {
                $this->deletePropertyRecords($property);

                return true;
            }

            $this->archiveLeasesForUnit($unit, $property);
            $unit->loadMissing('leaseDocuments');
            $unit->deleteLeaseDocuments();
            $unit->delete();

            return false;
        });
    }

    /**
     * Remove a property and every unit, keeping related rental IDs as Deleted Prop.
     */
    public function removeProperty(Property $property): void
    {
        DB::transaction(fn () => $this->deletePropertyRecords($property));
    }

    private function deletePropertyRecords(Property $property): void
    {
        $property->load(['units.leaseDocuments']);

        foreach ($property->units as $unit) {
            $unit->deleteLeaseDocuments();
        }

        foreach ($this->leasesForProperty($property) as $lease) {
            $this->archiveLease($lease, $property, $lease->unit);
        }

        $property->delete();
    }

    private function archiveLeasesForUnit(Unit $unit, Property $property): void
    {
        $leases = UnitLease::query()
            ->where('unit_id', $unit->id)
            ->get();

        foreach ($leases as $lease) {
            $this->archiveLease($lease, $property, $unit);
        }
    }

    /**
     * @return iterable<int, UnitLease>
     */
    private function leasesForProperty(Property $property): iterable
    {
        return UnitLease::query()
            ->where('property_id', $property->id)
            ->with('unit')
            ->get();
    }

    private function archiveLease(UnitLease $lease, Property $property, ?Unit $unit): void
    {
        if ($lease->property_deleted) {
            return;
        }

        $lease->forceFill([
            'archived_property_nick_name' => $property->building_nick_name,
            'archived_property_name' => $property->building_name,
            'archived_unit_name' => $unit?->displayName(),
            'archived_unit_address' => $unit?->unit_address,
            'property_deleted' => true,
            'rental_active' => false,
            'property_id' => null,
            'unit_id' => null,
        ])->save();
    }
}
