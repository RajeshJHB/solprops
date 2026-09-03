<?php

namespace App\Http\Requests;

use App\Models\RentalPortfolio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnRentalPortfolioUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var RentalPortfolio|null $portfolio */
        $portfolio = $this->route('rentalPortfolio');

        return $portfolio instanceof RentalPortfolio
            && ($this->user()?->rentalPortfolios()->whereKey($portfolio->id)->exists() ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var RentalPortfolio $portfolio */
        $portfolio = $this->route('rentalPortfolio');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rental_portfolios', 'name')->ignore($portfolio->id),
            ],
        ];
    }
}
