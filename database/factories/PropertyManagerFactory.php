<?php

namespace Database\Factories;

use App\Enums\LicenceTier;
use App\Models\PropertyManager;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyManager>
 */
class PropertyManagerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tier = LicenceTier::default();

        return [
            'user_id' => User::factory(),
            'display_name' => fake()->company(),
            'nickname' => fake()->unique()->bothify('Portfolio-????-##'),
            'licence_tier' => $tier,
            'max_properties' => $tier->maxActiveRentals(),
            'rental_id_sequence' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (PropertyManager $portfolio): void {
            if (! $portfolio->user_id) {
                return;
            }

            User::query()
                ->whereKey($portfolio->user_id)
                ->update(['active_property_manager_id' => $portfolio->id]);
        });
    }

    public function tier(LicenceTier $tier): static
    {
        return $this->state(fn (array $attributes): array => [
            'licence_tier' => $tier,
            'max_properties' => $tier->maxActiveRentals(),
        ]);
    }
}
