<?php

namespace Database\Factories;

use App\Enums\PersonTitle;
use App\Models\Landlord;
use App\Models\PropertyManager;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Landlord>
 */
class LandlordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'user_id' => null,
            'unique_code' => strtoupper(fake()->unique()->bothify('LL-###??')),
            'title' => fake()->optional()->randomElement(PersonTitle::cases()),
            'company_name' => fake()->optional()->company(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->optional()->firstName(),
            'surname' => fake()->lastName(),
            'telephone' => fake()->optional()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'company_registration_number' => fake()->optional()->numerify('########/##'),
            'vat_number' => fake()->optional()->numerify('4########'),
            'postal_address' => fake()->optional()->address(),
            'physical_address' => fake()->optional()->address(),
        ];
    }
}
