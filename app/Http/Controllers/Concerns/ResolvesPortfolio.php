<?php

namespace App\Http\Controllers\Concerns;

use App\Models\PropertyManager;
use App\Support\CurrentPortfolio;
use Illuminate\Http\Request;

trait ResolvesPortfolio
{
    protected function portfolio(Request $request): PropertyManager
    {
        return app(CurrentPortfolio::class)->forUser($request->user());
    }

    protected function ensurePortfolioOwns(PropertyManager $portfolio, int $propertyManagerId): void
    {
        abort_unless($portfolio->id === $propertyManagerId, 404);
    }
}
