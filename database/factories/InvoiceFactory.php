<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\PropertyManager;
use App\Models\UnitLease;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_lease_id' => UnitLease::factory(),
            'property_manager_id' => function (array $attributes): int {
                return (int) UnitLease::query()->findOrFail($attributes['unit_lease_id'])->property_manager_id;
            },
            'created_by' => null,
            'number' => fake()->unique()->numberBetween(1, 999_999),
            'invoice_date' => now()->toDateString(),
            'invoice_month' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
            'amount' => fake()->randomFloat(2, 100, 8_000),
            'opening_balance' => 0,
            'deposit_required' => 0,
            'deposit_paid' => 0,
            'calculated_util' => 0,
            'charged_util' => 0,
            'header_snapshot' => null,
            'description' => fake()->optional()->sentence(),
            'rental_id' => function (array $attributes): string {
                return (string) UnitLease::query()->findOrFail($attributes['unit_lease_id'])->rental_id;
            },
            'tenant_name' => fake()->name(),
            'landlord_name' => fake()->name(),
            'property_name' => fake()->word(),
            'unit_name' => fake()->word(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (): array => [
            'created_by' => $user->id,
        ]);
    }

    public function forWorkspace(PropertyManager $workspace): static
    {
        return $this->state(fn (): array => [
            'property_manager_id' => $workspace->id,
        ]);
    }
}
