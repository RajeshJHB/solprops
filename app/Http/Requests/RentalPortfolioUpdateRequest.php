<?php

namespace App\Http\Requests;

use App\Models\RentalPortfolio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RentalPortfolioUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        /** @var RentalPortfolio|null $portfolio */
        $portfolio = $this->route('rental_portfolio');

        if (! $portfolio instanceof RentalPortfolio) {
            return false;
        }

        if ($user->isRoleManager()) {
            return true;
        }

        return (int) $this->input('user_id') === (int) $user->id
            && $portfolio->users()->where('users.id', $user->id)->exists();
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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if (! $user || $user->isRoleManager() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $allowed = $user->rentalPortfolios()
                    ->with('unitLeases:id')
                    ->get()
                    ->flatMap(fn ($portfolio) => $portfolio->unitLeases->pluck('id'))
                    ->map(fn ($id) => (int) $id)
                    ->unique();

                $selected = collect($this->input('unit_lease_ids', []))
                    ->map(fn ($id) => (int) $id);

                if ($selected->diff($allowed)->isNotEmpty()) {
                    $validator->errors()->add(
                        'unit_lease_ids',
                        'You can only assign rental IDs that already belong to your portfolios.'
                    );
                }
            },
        ];
    }
}
