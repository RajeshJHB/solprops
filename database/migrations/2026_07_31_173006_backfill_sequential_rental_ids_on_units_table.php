<?php

use App\Models\PropertyManager;
use App\Models\Unit;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        PropertyManager::query()->orderBy('id')->each(function (PropertyManager $portfolio): void {
            $legacyUnits = Unit::query()
                ->where('property_manager_id', $portfolio->id)
                ->whereNotNull('unit_custom_id')
                ->where('rental_active', true)
                ->where('lease_deactivated', false)
                ->orderBy('id')
                ->get()
                ->filter(fn (Unit $unit): bool => ! Unit::isSequentialRentalId($unit->unit_custom_id));

            foreach ($legacyUnits as $unit) {
                $unit->unit_custom_id = (string) $portfolio->claimNextRentalId();
                $unit->save();
            }
        });
    }

    public function down(): void
    {
        //
    }
};
