<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnRentalPortfolioStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->propertyManager !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('rental_portfolios', 'name')],
        ];
    }
}
