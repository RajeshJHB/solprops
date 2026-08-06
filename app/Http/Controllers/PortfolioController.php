<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\ActiveRentalPortfolioUpdateRequest;
use App\Http\Requests\PortfolioNicknameUpdateRequest;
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
