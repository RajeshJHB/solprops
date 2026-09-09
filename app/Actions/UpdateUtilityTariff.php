<?php

namespace App\Actions;

use App\Models\JournalType;
use Illuminate\Support\Facades\DB;

class UpdateUtilityTariff
{
    /**
     * @param  array{tax_rate: mixed, include_tax: mixed, bands: list<array<string, mixed>>}  $attributes
     */
    public function __invoke(JournalType $type, array $attributes): JournalType
    {
        return DB::transaction(function () use ($type, $attributes): JournalType {
            $type->update([
                'calculation_factor' => $attributes['tax_rate'],
                'include_tax' => $attributes['include_tax'],
            ]);

            $type->tariffBands()->delete();

            foreach (array_values($attributes['bands']) as $index => $band) {
                $type->tariffBands()->create([
                    'sort_order' => $index,
                    'units' => $this->nullableDecimal($band['units'] ?? null),
                    'cost_per_unit' => $band['cost_per_unit'],
                    'factor' => $band['factor'] ?? 1,
                ]);
            }

            return $type->refresh()->load('tariffBands');
        });
    }

    private function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 4);
    }
}
