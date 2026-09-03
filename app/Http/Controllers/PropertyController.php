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
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Support\PropertyInventoryRemover;
use App\Support\PropertyPlaceholderRental;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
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
        $scope = $this->rentalScope($request);

        return view('properties.index', [
            'properties' => $this->visibleProperties($request)
                ->withCount('units')
                ->orderBy('building_name')
                ->get(),
            'portfolio' => $scope->workspace() ?? $request->user()->propertyManager,
            'isRoleManager' => $this->canBypassRentalScope($request),
        ]);
    }

    public function create(Request $request): View
    {
        $workspace = $this->workspaceForPropertyCreate($request);

        return view('properties.create', [
            'portfolio' => $workspace,
            'canAdd' => true,
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function store(PropertyStoreRequest $request, PropertyPlaceholderRental $placeholderRental): RedirectResponse
    {
        $scope = $this->rentalScope($request);
        $workspace = $this->workspaceForPropertyCreate($request);

        $property = DB::transaction(function () use ($request, $placeholderRental, $scope, $workspace) {
            $property = $workspace->properties()->create($request->validated());
            $placeholderRental->createFor($property, $scope->isEmpty() ? null : $scope);

            return $property;
        });

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Property created with an inactive rental ID.');
    }

    public function show(Request $request, Property $property): View
    {
        $this->ensureRentalAccess($request, 'property', $property->id);

        $scope = $this->rentalScope($request);
        $unitIds = $scope->unitIds();
        $unrestricted = $this->canBypassRentalScope($request)
            || $property->unit_configuration === UnitConfiguration::Multiple;

        $property->load([
            'units' => fn ($query) => $unrestricted
                ? $query->orderBy('unit_name')->orderBy('id')->with(['landlord', 'tenant'])
                : $query
                    ->whereIn('id', $unitIds->isEmpty() ? [0] : $unitIds->all())
                    ->with(['landlord', 'tenant']),
        ]);

        return view('properties.show', compact('property'));
    }

    public function edit(Request $request, Property $property): View
    {
        $this->ensureRentalAccess($request, 'property', $property->id);

        $scope = $this->rentalScope($request);
        $unitIds = $scope->unitIds();
        $unrestricted = $this->canBypassRentalScope($request);

        $property->load([
            'units' => fn ($query) => $unrestricted
                ? $query->orderBy('unit_name')->orderBy('id')
                : $query
                    ->whereIn('id', $unitIds->isEmpty() ? [0] : $unitIds->all())
                    ->orderBy('unit_name')
                    ->orderBy('id'),
        ]);

        return view('properties.edit', [
            'property' => $property,
            'configurations' => UnitConfiguration::cases(),
        ]);
    }

    public function update(PropertyUpdateRequest $request, Property $property): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);

        $property->update($request->propertyAttributes());

        if ($property->unit_configuration === UnitConfiguration::Single) {
            $scope = $this->rentalScope($request);
            $unitIds = $scope->unitIds();
            $unrestricted = $this->canBypassRentalScope($request);

            foreach ($request->unitPhysicalAttributes() as $unitId => $attributes) {
                if (! $unrestricted && ! $unitIds->contains((int) $unitId)) {
                    continue;
                }

                $property->units()->whereKey($unitId)->update($attributes);
            }
        }

        return redirect()->route('properties.show', $property)->with('success', 'Property updated.');
    }

    public function createUnit(Request $request, Property $property): View|RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);
        $workspace = $this->workspaceForProperty($request, $property);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('properties.show', $property)
                ->with('error', 'Single-unit properties can only have one unit.');
        }

        return view('properties.units.create', [
            'property' => $property,
            'landlords' => $workspace->landlords()->orderBy('surname')->get(),
            'needsLandlord' => ! $property->units()->exists(),
        ]);
    }

    public function storeUnit(PropertyUnitStoreRequest $request, Property $property): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);
        $workspace = $this->workspaceForProperty($request, $property);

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
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $property->units()->create([
            ...$request->unitAttributes(),
            'property_manager_id' => $property->property_manager_id,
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
        $this->ensureRentalAccess($request, 'property', $property->id);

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
        $this->ensureRentalAccess($request, 'property', $property->id);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        return view('properties.units.edit', compact('property', 'unit'));
    }

    public function updateUnit(PropertyUnitUpdateRequest $request, Property $property, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $unit->update($request->unitAttributes());

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit updated.');
    }

    public function destroy(Request $request, Property $property, PropertyInventoryRemover $remover): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);

        $remover->removeProperty($property);

        return redirect()->route('properties.index')->with('success', 'Property deleted. Rental IDs were kept as Deleted Prop.');
    }

    /**
     * Role Managers may create into their active rental portfolio workspace, or
     * fall back to their own provisioned workspace. Other users must have an
     * active rental portfolio selected.
     */
    private function workspaceForPropertyCreate(Request $request): PropertyManager
    {
        $scope = $this->rentalScope($request);

        if (! $scope->isEmpty() && $scope->workspace()) {
            return $scope->workspace();
        }

        if ($this->canBypassRentalScope($request) && $request->user()?->propertyManager) {
            return $request->user()->propertyManager;
        }

        abort(403, 'Select an active rental portfolio first.');
    }
}
