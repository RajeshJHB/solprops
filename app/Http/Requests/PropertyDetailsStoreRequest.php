<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesRentableProperty;
use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyDetailsStoreRequest extends FormRequest
{
    use ValidatesRentableProperty;

    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $portfolioId = $this->user()?->activeWorkspaceId();

        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')->where('property_manager_id', $portfolioId),
            ],
            'landlord_id' => [
                'required',
                'integer',
                Rule::exists('landlords', 'id')->where('property_manager_id', $portfolioId),
            ],
            'main_address' => ['nullable', 'string'],
            ...$this->physicalPropertyRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->preparePhysicalFields();
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            $this->uniqueSubAddressAfter($this->selectedBuilding()),
            $this->uniquePropertyNameAfter($this->selectedBuilding()),
        ];
    }

    public function selectedBuilding(): ?Property
    {
        $propertyId = $this->integer('property_id') ?: null;

        if (! $propertyId) {
            return null;
        }

        return Property::query()->find($propertyId);
    }
}
