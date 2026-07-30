<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\PropertyStoreRequest;
use App\Http\Requests\PropertyUpdateRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class PropertyController extends Controller implements HasMiddleware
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

        return view('properties.index', [
            'properties' => $portfolio->properties()->withCount('units')->orderBy('building_name')->get(),
            'portfolio' => $portfolio,
        ]);
    }

    public function create(Request $request): View
    {
        $portfolio = $this->portfolio($request);

        return view('properties.create', [
            'portfolio' => $portfolio,
            'canAdd' => $portfolio->canAddProperty($portfolio->properties()->count()),
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function store(PropertyStoreRequest $request): RedirectResponse
    {
        $portfolio = $this->portfolio($request);

        if (! $portfolio->canAddProperty($portfolio->properties()->count())) {
            return redirect()
                ->route('properties.index')
                ->with('error', 'Licence limit reached. Ask a Role Manager to upgrade your licence.');
        }

        $property = $portfolio->properties()->create($request->validated());

        return redirect()->route('properties.show', $property)->with('success', 'Property created.');
    }

    public function show(Request $request, Property $property): View
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->load(['units.landlord', 'units.tenant']);

        return view('properties.show', compact('property'));
    }

    public function edit(Request $request, Property $property): View
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->load('units');

        return view('properties.edit', [
            'property' => $property,
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function update(PropertyUpdateRequest $request, Property $property): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->update($request->propertyAttributes());

        foreach ($request->unitPhysicalAttributes() as $unitId => $attributes) {
            $property->units()->whereKey($unitId)->update($attributes);
        }

        return redirect()->route('properties.show', $property)->with('success', 'Property updated.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->delete();

        return redirect()->route('properties.index')->with('success', 'Property deleted.');
    }
}
