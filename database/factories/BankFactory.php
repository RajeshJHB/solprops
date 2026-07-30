<?php

namespace Database\Factories;

use App\Models\Bank;
use App\Models\PropertyManager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bank>
 */
class BankFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'name' => fake()->unique()->company().' Bank',
            'branch_code' => fake()->optional()->numerify('######'),
            'swift_code' => fake()->optional()->bothify('????##??'),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
