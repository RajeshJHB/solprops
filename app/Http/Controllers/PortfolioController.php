<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsurePropertyManager;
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
