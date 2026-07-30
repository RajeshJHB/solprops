<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LandlordBankAccountStoreRequest extends FormRequest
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
            'bank_id' => [
                'nullable',
                'integer',
                Rule::exists('banks', 'id')->where('property_manager_id', $portfolioId),
            ],
            'account_name' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:100'],
            'account_type' => ['nullable', 'string', 'max:100'],
            'other_details' => ['nullable', 'string'],
        ];
    }
}
