<?php

namespace Database\Factories;

use App\Models\UnitLease;
use App\Models\UnitLeaseNoteLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitLeaseNoteLine>
 */
class UnitLeaseNoteLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_lease_id' => UnitLease::factory(),
            'noted_on' => '2026-03-15',
            'amount' => 250,
            'note' => 'Deposit',
            'sort_order' => 0,
        ];
    }
}
