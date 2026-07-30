<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortfolioNicknameUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->propertyManager !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $portfolioId = $this->user()?->active_property_manager_id;

        return [
            'nickname' => [
                'required',
                'string',
                'max:100',
                Rule::unique('property_managers', 'nickname')->ignore($portfolioId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nickname.unique' => 'That portfolio nickname is already taken.',
        ];
    }
}
