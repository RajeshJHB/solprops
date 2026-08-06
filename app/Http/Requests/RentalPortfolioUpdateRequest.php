<?php

namespace App\Http\Requests;

use App\Models\RentalPortfolio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RentalPortfolioUpdateRequest extends FormRequest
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
        /** @var RentalPortfolio $portfolio */
        $portfolio = $this->route('rental_portfolio');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rental_portfolios', 'name')->ignore($portfolio->id),
            ],
            'unit_lease_ids' => ['required', 'array', 'min:1'],
            'unit_lease_ids.*' => ['integer', 'exists:unit_leases,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
