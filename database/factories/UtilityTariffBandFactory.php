<?php

namespace Database\Factories;

use App\Enums\JournalKind;
use App\Models\JournalType;
use App\Models\UtilityTariffBand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UtilityTariffBand>
 */
class UtilityTariffBandFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_type_id' => JournalType::factory()->state([
                'kind' => JournalKind::Utility,
            ]),
            'sort_order' => 0,
            'units' => 100,
            'cost_per_unit' => 2.5,
            'factor' => 1,
        ];
    }
}
