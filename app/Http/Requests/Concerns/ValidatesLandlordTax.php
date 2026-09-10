<?php

namespace App\Http\Requests\Concerns;

use App\Enums\TaxInclusion;
use Illuminate\Validation\Rule;

trait ValidatesLandlordTax
{
    /**
     * @return array<string, mixed>
     */
    protected function taxRules(): array
    {
        $charging = $this->boolean('charge_tax');

        return [
            'charge_tax' => ['required', 'boolean'],
            'vat_number' => [$charging ? 'required' : 'nullable', 'string', 'max:100'],
            'tax_type' => [$charging ? 'required' : 'nullable', 'string', 'max:100'],
            'tax_percentage' => [$charging ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100'],
            'tax_inclusion' => [$charging ? 'required' : 'nullable', Rule::enum(TaxInclusion::class)],
        ];
    }

    protected function prepareTaxForValidation(): void
    {
        $charging = $this->boolean('charge_tax');
        $merge = ['charge_tax' => $charging];

        if (! $charging) {
            $merge['vat_number'] = null;
            $merge['tax_type'] = null;
            $merge['tax_percentage'] = null;
            $merge['tax_inclusion'] = null;
        }

        $this->merge($merge);
    }
}
