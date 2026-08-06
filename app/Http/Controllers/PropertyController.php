<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\PropertyStoreRequest;
use App\Http\Requests\PropertyUnitStoreRequest;
use App\Http\Requests\PropertyUnitUpdateRequest;
use App\Http\Requests\PropertyUpdateRequest;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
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
            'canAdd' => true,
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function store(PropertyStoreRequest $request): RedirectResponse
    {
        $portfolio = $this->portfolio($request);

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

        $property->load(['units' => fn ($query) => $query->orderBy('unit_name')->orderBy('id')]);

        return view('properties.edit', [
            'property' => $property,
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function update(PropertyUpdateRequest $request, Property $property): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->update($request->propertyAttributes());

        // Single-unit properties still save physical details on the property edit form.
        // Multiple-unit properties edit each unit individually.
        if ($property->unit_configuration === UnitConfiguration::Single) {
            foreach ($request->unitPhysicalAttributes() as $unitId => $attributes) {
                $property->units()->whereKey($unitId)->update($attributes);
            }
        }

        return redirect()->route('properties.show', $property)->with('success', 'Property updated.');
    }

    public function createUnit(Request $request, Property $property): View|RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $this->ensurePortfolioOwns($portfolio, $property->property_manager_id);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('properties.show', $property)
                ->with('error', 'Single-unit properties can only have one unit.');
        }

        return view('properties.units.create', [
            'property' => $property,
            'landlords' => $portfolio->landlords()->orderBy('surname')->get(),
            'needsLandlord' => ! $property->units()->exists(),
        ]);
    }

    public function storeUnit(PropertyUnitStoreRequest $request, Property $property): RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $this->ensurePortfolioOwns($portfolio, $property->property_manager_id);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('properties.show', $property)
                ->with('error', 'Single-unit properties can only have one unit.');
        }

        $landlordId = $request->validated('landlord_id');
        if (! $landlordId) {
            $landlordId = $property->units()->value('landlord_id');
        }

        abort_unless(filled($landlordId), 422);

        $landlord = Landlord::query()->findOrFail($landlordId);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);

        $property->units()->create([
            ...$request->unitAttributes(),
            'property_manager_id' => $portfolio->id,
            'landlord_id' => $landlord->id,
            'rental_active' => false,
            'month_to_month' => false,
            'lease_deactivated' => false,
            'unit_custom_id' => null,
        ]);

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit added.');
    }

    public function checkUnitAddress(Request $request, Property $property): JsonResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $address = trim((string) $request->query('unit_address', ''));

        if ($address === '') {
            return response()->json([
                'available' => false,
                'message' => 'Unit address is required.',
            ]);
        }

        $taken = $property->units()
            ->where('unit_address', $address)
            ->exists();

        return response()->json([
            'available' => ! $taken,
            'message' => $taken
                ? 'This address is already used on this property.'
                : 'Address is available.',
        ]);
    }

    public function editUnit(Request $request, Property $property, Unit $unit): View
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);

        return view('properties.units.edit', compact('property', 'unit'));
    }

    public function updateUnit(PropertyUnitUpdateRequest $request, Property $property, Unit $unit): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);

        $unit->update($request->unitAttributes());

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit updated.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        $property->delete();

        return redirect()->route('properties.index')->with('success', 'Property deleted.');
    }
}
