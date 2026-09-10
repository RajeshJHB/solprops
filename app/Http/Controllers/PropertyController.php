<?php

namespace App\Http\Controllers;

use App\Actions\CreateRentableProperty;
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
        $scope = $this->rentalScope($request);

        return view('properties.index', [
            'properties' => $this->workspaceBuildings($request)
                ->withCount('units')
                ->orderBy('building_name')
                ->get(),
            'portfolio' => $scope->workspace() ?? $request->user()->propertyManager,
            'viewingAllWorkspaces' => $this->listsAllWorkspaces($request),
        ]);
    }

    public function create(Request $request): View
    {
        $workspace = $this->workspaceForPropertyCreate($request);

        return view('properties.create', [
            'portfolio' => $workspace,
            'canAdd' => true,
        ]);
    }

    public function store(PropertyStoreRequest $request): RedirectResponse
    {
        $workspace = $this->workspaceForPropertyCreate($request);

        $scope = $this->rentalScope($request);

        $property = $workspace->properties()->create([
            ...$request->validated(),
            'unit_configuration' => UnitConfiguration::Multiple,
            'rental_portfolio_id' => $scope->portfolio?->id,
        ]);

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Building created.');
    }

    public function show(Request $request, Property $property): View
    {
        $this->ensureBuildingAccess($request, $property);

        return view('properties.show', compact('property'));
    }

    public function edit(Request $request, Property $property): View
    {
        $this->ensureBuildingAccess($request, $property);

        return view('properties.edit', [
            'property' => $property,
        ]);
    }

    public function update(PropertyUpdateRequest $request, Property $property): RedirectResponse
    {
        $this->ensureBuildingAccess($request, $property);

        $property->update($request->propertyAttributes());
        $property->units()->update(['main_address' => $property->building_address]);

        return redirect()->route('properties.show', $property)->with('success', 'Building updated.');
    }

    public function createUnit(Request $request, Property $property): View
    {
        $this->ensureBuildingAccess($request, $property);
        $workspace = $this->workspaceForProperty($request, $property);

        return view('properties.units.create', [
            'property' => $property,
            'buildings' => collect([$property]),
            'lockBuilding' => true,
            'landlords' => $workspace->landlords()->orderBy('surname')->get(),
            'needsLandlord' => ! $property->units()->exists(),
            'formAction' => route('properties.units.store', $property),
            'checkAddressUrl' => route('properties.units.check-address', $property),
        ]);
    }

    public function storeUnit(
        PropertyUnitStoreRequest $request,
        Property $property,
        CreateRentableProperty $createRentableProperty,
    ): RedirectResponse {
        $this->ensureBuildingAccess($request, $property);
        $workspace = $this->workspaceForProperty($request, $property);

        $landlordId = $request->validated('landlord_id');
        if (! $landlordId) {
            $landlordId = $property->units()->value('landlord_id');
        }

        abort_unless(filled($landlordId), 422);

        $landlord = Landlord::query()->findOrFail($landlordId);
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $scope = $this->rentalScope($request);
        $createRentableProperty(
            $workspace,
            $property,
            $landlord,
            $request->unitAttributes(),
            $scope->isEmpty() ? null : $scope,
        );

        return redirect()
            ->route('property-details.index')
            ->with('success', 'Property added with an inactive lease ID.');
    }

    public function checkUnitAddress(Request $request, Property $property): JsonResponse
    {
        $this->ensureBuildingAccess($request, $property);

        $address = trim((string) $request->query('unit_address', ''));

        if ($address === '') {
            return response()->json([
                'available' => false,
                'message' => 'Billing ref is required.',
            ]);
        }

        $ignoreUnitId = $request->integer('ignore_unit_id') ?: null;

        if ($ignoreUnitId && ! $property->units()->whereKey($ignoreUnitId)->exists()) {
            $ignoreUnitId = null;
        }

        $taken = Unit::subAddressIsTaken(
            $property->property_manager_id,
            $address,
            $property->id,
            null,
            $ignoreUnitId,
        );

        return response()->json([
            'available' => ! $taken,
            'message' => $taken
                ? 'This billing ref is already used on this building.'
                : 'Billing ref is available.',
        ]);
    }

    public function showUnit(Request $request, Property $property, Unit $unit): View
    {
        $this->ensureBuildingAccess($request, $property);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        return view('properties.units.show', compact('property', 'unit'));
    }

    public function editUnit(Request $request, Property $property, Unit $unit): View
    {
        $this->ensureBuildingAccess($request, $property);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        return view('properties.units.edit', compact('property', 'unit'));
    }

    public function updateUnit(PropertyUnitUpdateRequest $request, Property $property, Unit $unit): RedirectResponse
    {
        $this->ensureBuildingAccess($request, $property);
        abort_unless((int) $unit->property_id === (int) $property->id, 404);
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $unit->update($request->unitAttributes());

        return redirect()
            ->route('properties.units.show', [$property, $unit])
            ->with('success', 'Property updated.');
    }

    public function destroy(Request $request, Property $property, PropertyInventoryRemover $remover): RedirectResponse
    {
        $this->ensureBuildingAccess($request, $property);

        $remover->removeProperty($property);

        return redirect()->route('properties.index')->with('success', 'Building deleted. Lease IDs were kept as Deleted Prop.');
    }

    /**
     * Buildings are workspace containers and can exist before any lease ID is allocated.
     */
    private function ensureBuildingAccess(Request $request, Property $property): void
    {
        $this->workspaceForProperty($request, $property);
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
