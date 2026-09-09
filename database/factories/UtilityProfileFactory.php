<?php

namespace Database\Factories;

use App\Models\PropertyManager;
use App\Models\UtilityProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UtilityProfile>
 */
class UtilityProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'name' => fake()->unique()->words(3, true),
        ];
    }
}
