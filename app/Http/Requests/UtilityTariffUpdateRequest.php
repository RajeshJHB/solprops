<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UtilityTariffUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canConfigureUtilityTypes() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tax_rate' => ['required', 'numeric', 'min:0'],
            'include_tax' => ['required', 'boolean'],
            'bands' => ['required', 'array', 'min:1', 'max:40'],
            'bands.*.units' => ['nullable', 'numeric', 'min:0'],
            'bands.*.cost_per_unit' => ['required', 'numeric', 'min:0'],
            'bands.*.factor' => ['required', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $bands = collect($this->input('bands', []))
            ->filter(function (mixed $band): bool {
                if (! is_array($band)) {
                    return false;
                }

                return filled($band['units'] ?? null)
                    || filled($band['cost_per_unit'] ?? null);
            })
            ->map(function (array $band): array {
                $band['units'] = $this->normalizeDecimal($band['units'] ?? null);
                $band['cost_per_unit'] = $this->normalizeDecimal($band['cost_per_unit'] ?? null);
                $band['factor'] = $this->normalizeDecimal($band['factor'] ?? null);

                return $band;
            })
            ->values()
            ->all();

        $this->merge([
            'tax_rate' => $this->normalizeDecimal($this->input('tax_rate')),
            'include_tax' => $this->boolean('include_tax'),
            'bands' => $bands,
        ]);
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $previousUpper = null;

                foreach ($this->input('bands', []) as $index => $band) {
                    if (! is_array($band) || ! filled($band['units'] ?? null)) {
                        continue;
                    }

                    $upper = (float) $band['units'];

                    if ($previousUpper !== null && $upper <= $previousUpper) {
                        $validator->errors()->add(
                            "bands.$index.units",
                            'Each block must end higher than the previous one (for example 500, then 1000).',
                        );
                    }

                    $previousUpper = $upper;
                }
            },
        ];
    }

    private function normalizeDecimal(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = str_replace(' ', '', trim($value));

        if ($trimmed === '') {
            return $trimmed;
        }

        if (str_contains($trimmed, ',') && ! str_contains($trimmed, '.')) {
            return str_replace(',', '.', $trimmed);
        }

        if (str_contains($trimmed, '.') && str_contains($trimmed, ',')) {
            return str_replace(',', '.', str_replace('.', '', $trimmed));
        }

        return $trimmed;
    }
}
