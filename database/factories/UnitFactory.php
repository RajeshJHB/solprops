<?php

namespace Database\Factories;

use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'property_id' => Property::factory(),
            'landlord_id' => Landlord::factory(),
            'manager_id' => null,
            'landlord_bank_account_id' => null,
            'tenant_id' => null,
            'for_business' => false,
            'business_name' => null,
            'unit_custom_id' => null,
            'unit_name' => null,
            'main_address' => fake()->streetAddress(),
            'rental_active' => false,
            'lease_start_date' => null,
            'lease_end_date' => null,
            'month_to_month' => false,
            'month_to_month_start_date' => null,
            'lease_deactivated' => false,
            'lease_deactivated_on' => null,
            'lease_end_reason' => null,
            'unit_address' => fake()->secondaryAddress(),
            'unit_size' => fake()->randomElement(['45m2', '60m2', '90m2']),
            'bedrooms' => fake()->numberBetween(0, 4),
            'lounge' => true,
            'dining' => fake()->boolean(),
            'kitchen' => true,
            'open_plan' => fake()->boolean(),
            'bathrooms' => fake()->numberBetween(1, 3),
            'parking_covered' => fake()->numberBetween(0, 2),
            'parking_open' => fake()->numberBetween(0, 2),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
