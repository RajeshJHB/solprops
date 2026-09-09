<?php

namespace Database\Factories;

use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\UnitLease;
use App\Models\UnitLeaseDefaultLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitLeaseDefaultLine>
 */
class UnitLeaseDefaultLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit_lease_id' => UnitLease::factory(),
            'kind' => JournalKind::Debit,
            'journal_type_id' => JournalType::factory()->state([
                'kind' => JournalKind::Debit,
            ]),
            'amount' => 1500,
            'sort_order' => 0,
        ];
    }
}
