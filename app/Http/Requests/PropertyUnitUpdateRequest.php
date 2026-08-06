<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PropertyUnitUpdateRequest extends FormRequest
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
        return [
            'unit_name' => ['nullable', 'string', 'max:255'],
            'unit_size' => ['nullable', 'string', 'max:50'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'lounge' => ['sometimes', 'boolean'],
            'dining' => ['sometimes', 'boolean'],
            'kitchen' => ['sometimes', 'boolean'],
            'open_plan' => ['sometimes', 'boolean'],
            'parking_covered' => ['nullable', 'integer', 'min:0', 'max:50'],
            'parking_open' => ['nullable', 'integer', 'min:0', 'max:50'],
            'description' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'lounge' => $this->boolean('lounge'),
            'dining' => $this->boolean('dining'),
            'kitchen' => $this->boolean('kitchen'),
            'open_plan' => $this->boolean('open_plan'),
        ]);
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            /** @var Property $property */
            $property = $this->route('property');
            /** @var Unit $unit */
            $unit = $this->route('unit');

            if ((int) $unit->property_id !== (int) $property->id) {
                $validator->errors()->add('unit_name', 'This unit does not belong to the property.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function unitAttributes(): array
    {
        return [
            'unit_name' => $this->validated('unit_name'),
            'unit_size' => $this->validated('unit_size'),
            'bedrooms' => $this->validated('bedrooms'),
            'bathrooms' => $this->validated('bathrooms'),
            'lounge' => $this->boolean('lounge'),
            'dining' => $this->boolean('dining'),
            'kitchen' => $this->boolean('kitchen'),
            'open_plan' => $this->boolean('open_plan'),
            'parking_covered' => $this->validated('parking_covered') ?? 0,
            'parking_open' => $this->validated('parking_open') ?? 0,
            'description' => $this->validated('description'),
        ];
    }
}
