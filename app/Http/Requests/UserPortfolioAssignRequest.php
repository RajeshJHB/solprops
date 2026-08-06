<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserPortfolioAssignRequest extends FormRequest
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
        /** @var User $target */
        $target = $this->route('user');

        return [
            'active_rental_portfolio_id' => [
                'nullable',
                'integer',
                Rule::exists('rental_portfolio_user', 'rental_portfolio_id')
                    ->where(fn ($query) => $query->where('user_id', $target->id)),
            ],
        ];
    }
}
