<?php

namespace App\Http\Requests;

use App\Enums\PersonTitle;
use App\Http\Requests\Concerns\ValidatesLandlordTax;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LandlordStoreRequest extends FormRequest
{
    use ValidatesLandlordTax;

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
            'unique_code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('landlords', 'unique_code')->where('property_manager_id', $portfolioId),
            ],
            'title' => ['nullable', 'string', Rule::enum(PersonTitle::class)],
            'company_name' => ['nullable', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'company_registration_number' => ['nullable', 'string', 'max:100'],
            'postal_address' => ['nullable', 'string'],
            'physical_address' => ['nullable', 'string'],
            ...$this->taxRules(),
            'bank_id' => [
                'nullable',
                'integer',
                Rule::exists('banks', 'id')->where('property_manager_id', $portfolioId),
            ],
            'account_name' => ['nullable', 'required_with:account_number', 'string', 'max:255'],
            'account_number' => ['nullable', 'required_with:account_name', 'string', 'max:100'],
            'account_type' => ['nullable', 'string', 'max:100'],
            'other_details' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareTaxForValidation();
    }
}
