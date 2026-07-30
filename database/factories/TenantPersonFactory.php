<?php

namespace Database\Factories;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use App\Enums\TenantPersonKind;
use App\Models\Tenant;
use App\Models\TenantPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantPerson>
 */
class TenantPersonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'kind' => fake()->randomElement(TenantPersonKind::cases()),
            'title' => fake()->optional()->randomElement(PersonTitle::cases()),
            'name' => fake()->firstName(),
            'middle_name' => fake()->optional()->firstName(),
            'surname' => fake()->lastName(),
            'phone' => fake()->optional()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'id_type' => fake()->optional()->randomElement(IdDocumentType::cases()),
            'id_number' => fake()->optional()->numerify('############'),
            'note' => fake()->optional()->sentence(),
            'sort_order' => 0,
        ];
    }

    public function contact(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => TenantPersonKind::Contact,
        ]);
    }

    public function occupant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => TenantPersonKind::Occupant,
        ]);
    }
}
