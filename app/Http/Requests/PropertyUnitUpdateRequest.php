<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesRentableProperty;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PropertyUnitUpdateRequest extends FormRequest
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
        return $this->physicalPropertyRules();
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
        /** @var Unit $unit */
        $unit = $this->route('unit');

        return [
            $this->uniqueSubAddressAfter($property, $unit->id),
            $this->uniquePropertyNameAfter($property, $unit->id),
            function (Validator $validator) use ($property, $unit): void {
                if ((int) $unit->property_id !== (int) $property->id) {
                    $validator->errors()->add('unit_name', 'This unit does not belong to the property.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function unitAttributes(): array
    {
        return $this->physicalAttributes();
    }
}
