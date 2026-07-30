<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankStoreRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('banks', 'name')->where('property_manager_id', $portfolioId),
            ],
            'branch_code' => ['nullable', 'string', 'max:50'],
            'swift_code' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],
        ];
    }
}
