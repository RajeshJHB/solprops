<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Property $property */
        $property = $this->route('property');
        $portfolioId = $this->user()?->activeWorkspaceId();

        return [
            'building_name' => ['required', 'string', 'max:255'],
            'building_nick_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('properties', 'building_nick_name')
                    ->where('property_manager_id', $portfolioId)
                    ->ignore($property->id),
            ],
            'building_address' => ['required', 'string'],
            'note' => ['nullable', 'string'],
            'units' => ['nullable', 'array'],
            'units.*.unit_name' => ['nullable', 'string', 'max:255'],
            'units.*.unit_size' => ['nullable', 'string', 'max:50'],
            'units.*.bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'units.*.bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'units.*.lounge' => ['sometimes', 'boolean'],
            'units.*.dining' => ['sometimes', 'boolean'],
            'units.*.kitchen' => ['sometimes', 'boolean'],
            'units.*.open_plan' => ['sometimes', 'boolean'],
            'units.*.parking_covered' => ['nullable', 'integer', 'min:0', 'max:50'],
            'units.*.parking_open' => ['nullable', 'integer', 'min:0', 'max:50'],
            'units.*.description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'units.*.unit_name' => 'property name',
            'units.*.unit_size' => 'property size',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'building_address' => $this->filled('building_address')
                ? trim((string) $this->input('building_address'))
                : null,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Property $property */
            $property = $this->route('property');
            $unitIds = collect($this->input('units', []))->keys()->map(fn ($id) => (int) $id);
            $ownedIds = $property->units()->pluck('id')->map(fn ($id) => (int) $id);

            foreach ($unitIds as $unitId) {
                if (! $ownedIds->contains($unitId)) {
                    $validator->errors()->add("units.{$unitId}", 'This unit does not belong to the property.');
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function propertyAttributes(): array
    {
        return $this->safe()->only([
            'building_name',
            'building_nick_name',
            'building_address',
            'note',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function unitPhysicalAttributes(): array
    {
        $units = [];

        foreach ($this->input('units', []) as $unitId => $fields) {
            if (! is_array($fields)) {
                continue;
            }

            $units[(int) $unitId] = [
                'unit_name' => $fields['unit_name'] ?? null,
                'unit_size' => $fields['unit_size'] ?? null,
                'bedrooms' => $fields['bedrooms'] ?? null,
                'bathrooms' => $fields['bathrooms'] ?? null,
                'lounge' => filter_var($fields['lounge'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'dining' => filter_var($fields['dining'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'kitchen' => filter_var($fields['kitchen'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'open_plan' => filter_var($fields['open_plan'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'parking_covered' => $fields['parking_covered'] ?? 0,
                'parking_open' => $fields['parking_open'] ?? 0,
                'description' => $fields['description'] ?? null,
            ];
        }

        return $units;
    }
}
