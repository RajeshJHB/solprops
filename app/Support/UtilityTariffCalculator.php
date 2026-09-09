<?php

namespace App\Support;

use App\Models\UtilityTariffBand;

class UtilityTariffCalculator
{
    /**
     * @param  list<UtilityTariffBand|array<string, mixed>>  $bands
     */
    public function cost(float $usage, array $bands, float $taxRate = 1.0, bool $includeTax = false): float
    {
        if ($usage <= 0 || $bands === []) {
            return 0.0;
        }

        $remaining = $usage;
        $subtotal = 0.0;
        $previousUpper = 0.0;
        $rows = array_values($bands);
        $lastIndex = count($rows) - 1;

        foreach ($rows as $index => $band) {
            $upper = $this->bandUnits($band);
            $rate = $this->bandRate($band);
            $isOpenEnded = $index === $lastIndex || $upper === null;
            $width = $isOpenEnded ? $remaining : max(0.0, $upper - $previousUpper);
            $take = min($remaining, $width);

            $subtotal += $take * $rate;
            $remaining -= $take;

            if (! $isOpenEnded) {
                $previousUpper = $upper;
            }

            if ($remaining <= 0) {
                break;
            }
        }

        $multiplier = $includeTax ? $taxRate : 1.0;

        return round($subtotal * $multiplier, 2);
    }

    /**
     * @param  UtilityTariffBand|array<string, mixed>  $band
     */
    private function bandUnits(UtilityTariffBand|array $band): ?float
    {
        $units = $band instanceof UtilityTariffBand
            ? $band->units
            : ($band['units'] ?? null);

        if ($units === null || $units === '') {
            return null;
        }

        return (float) $units;
    }

    /**
     * @param  UtilityTariffBand|array<string, mixed>  $band
     */
    private function bandRate(UtilityTariffBand|array $band): float
    {
        if ($band instanceof UtilityTariffBand) {
            return (float) $band->cost_per_unit * (float) $band->factor;
        }

        return (float) ($band['cost_per_unit'] ?? 0) * (float) ($band['factor'] ?? 1);
    }
}
