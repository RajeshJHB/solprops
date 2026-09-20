<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesRentableProperty;
use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyUnitStoreRequest extends FormRequest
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
        /** @var Property $property */
        $property = $this->route('property');
        $portfolioId = $this->user()?->activeWorkspaceId();
        $needsLandlord = ! $property->units()->exists();

        return [
            'landlord_id' => [
                Rule::requiredIf($needsLandlord),
                'nullable',
                'integer',
                Rule::exists('landlords', 'id')->where('property_manager_id', $portfolioId),
            ],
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
        /** @var Property $property */
        $property = $this->route('property');

        return [$this->uniqueSubAddressAfter($property), $this->uniquePropertyNameAfter($property)];
    }

    /**
     * @return array<string, mixed>
     */
    public function unitAttributes(): array
    {
        return $this->physicalAttributes();
    }
}
