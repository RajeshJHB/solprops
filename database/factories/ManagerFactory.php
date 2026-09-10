<?php

namespace Database\Factories;

use App\Models\Manager;
use App\Models\PropertyManager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manager>
 */
class ManagerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'name' => fake()->unique()->name(),
            'address' => fake()->optional()->address(),
            'telephone' => fake()->optional()->numerify('0## ### ####'),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
