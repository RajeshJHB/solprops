<?php

namespace App\Http\Requests;

use App\Enums\UnitConfiguration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyStoreRequest extends FormRequest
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
        $portfolioId = $this->user()?->propertyManager?->id;

        return [
            'building_name' => ['required', 'string', 'max:255'],
            'building_nick_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('properties', 'building_nick_name')->where('property_manager_id', $portfolioId),
            ],
            'building_address' => ['nullable', 'string'],
            'unit_configuration' => ['required', Rule::enum(UnitConfiguration::class)],
            'note' => ['nullable', 'string'],
        ];
    }
}
