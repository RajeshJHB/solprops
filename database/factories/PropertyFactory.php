<?php

namespace Database\Factories;

use App\Enums\UnitConfiguration;
use App\Models\Property;
use App\Models\PropertyManager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->streetName().' Estate';

        return [
            'property_manager_id' => PropertyManager::factory(),
            'building_name' => $name,
            'building_nick_name' => strtoupper(fake()->unique()->bothify('BLD-###')),
            'building_address' => fake()->address(),
            'unit_configuration' => fake()->randomElement(UnitConfiguration::cases()),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
