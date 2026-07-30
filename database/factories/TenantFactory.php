<?php

namespace Database\Factories;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use App\Models\PropertyManager;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_manager_id' => PropertyManager::factory(),
            'user_id' => null,
            'title' => fake()->optional()->randomElement(PersonTitle::cases()),
            'name' => fake()->firstName(),
            'middle_name' => fake()->optional()->firstName(),
            'surname' => fake()->lastName(),
            'company_name' => fake()->optional()->company(),
            'company_registration_number' => fake()->optional()->numerify('########/##'),
            'tax_number' => fake()->optional()->numerify('4########'),
            'primary_phone' => fake()->optional()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'id_type' => fake()->optional()->randomElement(IdDocumentType::cases()),
            'id_number' => fake()->optional()->numerify('############'),
            'work_address' => fake()->optional()->address(),
            'other_address' => fake()->optional()->address(),
            'reference' => fake()->optional()->sentence(),
            'other_information' => fake()->optional()->paragraph(),
            'credit_check_path' => null,
        ];
    }
}
