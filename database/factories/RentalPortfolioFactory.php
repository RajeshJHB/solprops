<?php

namespace Database\Factories;

use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RentalPortfolio>
 */
class RentalPortfolioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'name' => fake()->unique()->words(3, true),
            'created_by' => User::factory(),
        ];
    }
}
