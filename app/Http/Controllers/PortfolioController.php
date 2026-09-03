<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\ActiveRentalPortfolioUpdateRequest;
use App\Http\Requests\OwnRentalPortfolioDestroyRequest;
use App\Http\Requests\OwnRentalPortfolioStoreRequest;
use App\Http\Requests\OwnRentalPortfolioUpdateRequest;
use App\Http\Requests\PortfolioNicknameUpdateRequest;
use App\Models\RentalPortfolio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;

class PortfolioController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth',
            'verified',
            EnsurePropertyManager::class,
        ];
    }

    public function updateActive(ActiveRentalPortfolioUpdateRequest $request): RedirectResponse
    {
        $portfolioId = $request->validated('active_rental_portfolio_id');

        $request->user()->forceFill([
            'active_rental_portfolio_id' => $portfolioId ?: null,
        ])->save();

        return back()->with('success', 'Active portfolio updated.');
    }

    /**
     * Any property-manager user may create additional empty rental portfolios for themselves.
     * Role Managers can still allocate rental IDs on the Rental portfolios admin page.
     */
    public function storeOwn(OwnRentalPortfolioStoreRequest $request): RedirectResponse
    {
        $user = $request->user();
        $workspace = $user->propertyManager;

        $portfolio = RentalPortfolio::query()->create([
            'property_manager_id' => $workspace->id,
            'name' => $request->validated('name'),
            'created_by' => $user->id,
        ]);

        $portfolio->assignUser($user, $user);

        $user->forceFill([
            'active_rental_portfolio_id' => $portfolio->id,
        ])->save();

        return back()->with('success', 'Rental portfolio created and set as active.');
    }

    public function updateOwn(OwnRentalPortfolioUpdateRequest $request, RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $user = $request->user();

        $rentalPortfolio->update([
            'name' => $request->validated('name'),
        ]);

        $user->forceFill([
            'active_rental_portfolio_id' => $rentalPortfolio->id,
        ])->save();

        return back()->with('success', 'Portfolio updated and set as active.');
    }

    public function destroyOwn(OwnRentalPortfolioDestroyRequest $request, RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $user = $request->user();

        User::query()
            ->where('active_rental_portfolio_id', $rentalPortfolio->id)
            ->update(['active_rental_portfolio_id' => null]);

        $rentalPortfolio->delete();

        $fallback = $user->fresh()->rentalPortfolios()->orderBy('name')->first();

        if ($fallback) {
            $user->forceFill([
                'active_rental_portfolio_id' => $fallback->id,
            ])->save();
        }

        return back()->with('success', 'Portfolio deleted.');
    }

    public function updateNickname(PortfolioNicknameUpdateRequest $request): RedirectResponse
    {
        $portfolio = $request->user()->propertyManager;
        $nickname = $request->validated('nickname');

        $portfolio->forceFill([
            'nickname' => $nickname,
            'display_name' => $nickname,
        ])->save();

        return back()->with('success', 'Portfolio nickname updated.');
    }
}
