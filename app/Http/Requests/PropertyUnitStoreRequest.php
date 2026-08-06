<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyUnitStoreRequest extends FormRequest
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
        $portfolioId = $this->user()?->propertyManager?->id;
        $needsLandlord = ! $property->units()->exists();

        return [
            'landlord_id' => [
                Rule::requiredIf($needsLandlord),
                'nullable',
                'integer',
                Rule::exists('landlords', 'id')->where('property_manager_id', $portfolioId),
            ],
            'unit_name' => ['nullable', 'string', 'max:255'],
            'unit_address' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'unit_address')->where(
                    fn ($query) => $query->where('property_id', $property->id)
                ),
            ],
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
            'unit_address' => $this->filled('unit_address') ? trim((string) $this->input('unit_address')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function unitAttributes(): array
    {
        return [
            'unit_name' => $this->validated('unit_name'),
            'unit_address' => $this->validated('unit_address'),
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
