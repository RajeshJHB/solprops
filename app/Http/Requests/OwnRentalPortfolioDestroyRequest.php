<?php

namespace App\Http\Requests;

use App\Models\RentalPortfolio;
use Illuminate\Foundation\Http\FormRequest;

class OwnRentalPortfolioDestroyRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var RentalPortfolio|null $portfolio */
        $portfolio = $this->route('rentalPortfolio');

        return $portfolio instanceof RentalPortfolio
            && ($this->user()?->rentalPortfolios()->whereKey($portfolio->id)->exists() ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
