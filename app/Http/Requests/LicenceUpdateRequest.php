<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LicenceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRoleManager() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->boolean('unlimited')) {
            $this->merge(['max_active_lease_ids' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unlimited' => ['sometimes', 'boolean'],
            'max_active_lease_ids' => [
                'required_without:unlimited',
                'nullable',
                'integer',
                'min:1',
                'max:100000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'max_active_lease_ids' => 'active lease IDs',
        ];
    }
}
