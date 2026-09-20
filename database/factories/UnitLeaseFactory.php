<?php

namespace Database\Factories;

use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitLease>
 */
class UnitLeaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'property_id' => Property::factory(),
            'unit_id' => Unit::factory(),
            'rental_id' => (string) fake()->unique()->numberBetween(1, 9999),
            'landlord_id' => Landlord::factory(),
            'manager_id' => null,
            'landlord_bank_account_id' => null,
            'tenant_id' => null,
            'for_business' => false,
            'business_name' => null,
            'rental_active' => false,
            'lease_start_date' => null,
            'lease_end_date' => null,
            'month_to_month' => false,
            'month_to_month_start_date' => null,
            'lease_deactivated' => false,
            'lease_deactivated_on' => null,
            'lease_end_reason' => null,
        ];
    }
}
