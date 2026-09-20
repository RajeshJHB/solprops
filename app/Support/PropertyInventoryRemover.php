<?php

namespace App\Support;

use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Support\Facades\DB;

class PropertyInventoryRemover
{
    /**
     * Remove a unit and keep its lease IDs as Deleted. The building stays.
     */
    public function removeUnit(Unit $unit): bool
    {
        return DB::transaction(function () use ($unit): bool {
            $property = $unit->property;

            $this->archiveLeasesForUnit($unit, $property);
            $unit->loadMissing('leaseDocuments');
            $unit->deleteLeaseDocuments();
            $unit->delete();

            return false;
        });
    }

    /**
     * Remove a building and every property, keeping related lease IDs as Deleted.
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

    private function archiveLeasesForUnit(Unit $unit, ?Property $property): void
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

    private function archiveLease(UnitLease $lease, ?Property $property, ?Unit $unit): void
    {
        $lease->markDeleted($property, $unit, detachProperty: true);
    }
}
