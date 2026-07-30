<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class PropertyDetailsController extends Controller implements HasMiddleware
{
    use ResolvesPortfolio;

    public static function middleware(): array
    {
        return [
            'auth',
            'verified',
            EnsurePropertyManager::class,
        ];
    }

    public function index(Request $request): View
    {
        $portfolio = $this->portfolio($request);

        $properties = $portfolio->properties()
            ->withCount('units')
            ->orderBy('building_name')
            ->get();

        return view('property-details.index', [
            'singleUnitProperties' => $properties->where('unit_configuration', UnitConfiguration::Single)->values(),
            'multipleUnitProperties' => $properties->where('unit_configuration', UnitConfiguration::Multiple)->values(),
        ]);
    }

    public function show(Request $request, Property $property): View|RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        if ($property->unit_configuration === UnitConfiguration::Single) {
            $unit = $property->units()->first();

            if ($unit) {
                return redirect()->route('units.edit', $unit);
            }

            return redirect()->route('units.create', ['property_id' => $property->id]);
        }

        $property->load(['units.landlord', 'units.tenant']);

        return view('property-details.units', compact('property'));
    }
}
