<?php

namespace Database\Factories;

use App\Enums\JournalKind;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'unit_lease_id' => function (array $attributes): int {
                return (int) Invoice::query()->findOrFail($attributes['invoice_id'])->unit_lease_id;
            },
            'property_manager_id' => function (array $attributes): int {
                return (int) Invoice::query()->findOrFail($attributes['invoice_id'])->property_manager_id;
            },
            'journal_type_id' => JournalType::factory(),
            'kind' => JournalKind::Debit,
            'utility_service' => null,
            'utility_billing' => null,
            'entry_date' => now()->toDateString(),
            'previous_reading' => null,
            'current_reading' => null,
            'consumption' => null,
            'calculated_amount' => null,
            'amount' => fake()->randomFloat(2, 50, 2_000),
            'note' => null,
            'sort_order' => 0,
        ];
    }
}
