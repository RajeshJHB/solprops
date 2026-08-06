<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActiveRentalPortfolioUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'active_rental_portfolio_id' => [
                'nullable',
                'integer',
                Rule::exists('rental_portfolio_user', 'rental_portfolio_id')
                    ->where(fn ($query) => $query->where('user_id', $userId)),
            ],
        ];
    }
}
