<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalPortfolioStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRoleManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('rental_portfolios', 'name')],
            'unit_lease_ids' => ['required', 'array', 'min:1'],
            'unit_lease_ids.*' => ['integer', 'exists:unit_leases,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
