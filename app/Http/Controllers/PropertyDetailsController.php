<?php

namespace App\Http\Controllers;

use App\Actions\CreateRentableProperty;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\PropertyDetailsStoreRequest;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Http\JsonResponse;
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
        $sort = $request->string('sort')->toString();
        $direction = $request->string('dir')->toString() === 'desc' ? 'desc' : 'asc';
        $allowed = ['name', 'building', 'address', 'rental', 'tenant', 'status'];

        if (! in_array($sort, $allowed, true)) {
            $sort = 'name';
        }

        $units = $this->visibleUnits($request)
            ->with(['property', 'landlord', 'tenant'])
            ->get()
            ->sortBy(function (Unit $unit) use ($sort): string|int {
                return match ($sort) {
                    'building' => mb_strtolower($unit->buildingName().' '.$unit->buildingNickName()),
                    'address' => mb_strtolower($unit->main_address ?: $unit->property?->building_address ?: ''),
                    'rental' => (int) ($unit->unit_custom_id ?: 0),
                    'tenant' => mb_strtolower($unit->tenant?->displayName() ?: 'vacant'),
                    'status' => $unit->leaseStatusLabel(),
                    default => mb_strtolower($unit->displayName()),
                };
            }, descending: $direction === 'desc')
            ->values();

        return view('property-details.index', [
            'units' => $units,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(Request $request): View
    {
        $workspace = $this->workspaceForPropertyCreate($request);

        return view('property-details.create', [
            'property' => null,
            'buildings' => $this->workspaceBuildings($request)
                ->orderBy('building_nick_name')
                ->get(),
            'lockBuilding' => false,
            'landlords' => $workspace->landlords()->orderBy('surname')->get(),
            'needsLandlord' => true,
            'formAction' => route('property-details.store'),
            'checkAddressUrl' => route('property-details.check-address'),
        ]);
    }

    public function store(
        PropertyDetailsStoreRequest $request,
        CreateRentableProperty $createRentableProperty,
    ): RedirectResponse {
        $workspace = $this->workspaceForPropertyCreate($request);
        $building = $request->selectedBuilding();

        abort_unless($building !== null && (int) $building->property_manager_id === (int) $workspace->id, 404);

        $landlord = Landlord::query()->findOrFail($request->validated('landlord_id'));
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $scope = $this->rentalScope($request);
        $createRentableProperty(
            $workspace,
            $building,
            $landlord,
            $request->physicalAttributes(),
            $scope->isEmpty() ? null : $scope,
        );

        return redirect()
            ->route('property-details.index')
            ->with('success', 'Property created with an inactive lease ID.');
    }

    public function checkAddress(Request $request): JsonResponse
    {
        $workspace = $this->workspaceForPropertyCreate($request);
        $address = trim((string) $request->query('unit_address', ''));
        $propertyId = $request->integer('property_id') ?: null;

        if ($address === '') {
            return response()->json([
                'available' => false,
                'message' => 'Billing ref is required.',
            ]);
        }

        $building = $propertyId
            ? Property::query()
                ->where('property_manager_id', $workspace->id)
                ->find($propertyId)
            : null;

        if (! $building) {
            return response()->json([
                'available' => false,
                'message' => 'Choose a building first.',
            ]);
        }

        $taken = Unit::subAddressIsTaken(
            $workspace->id,
            $address,
            $building->id,
            null,
        );

        return response()->json([
            'available' => ! $taken,
            'message' => $taken
                ? 'This billing ref is already used on this building.'
                : 'Billing ref is available.',
        ]);
    }

    public function rentalIds(Request $request): View
    {
        $status = $request->string('status')->toString();
        if (! in_array($status, ['active', 'inactive', 'deleted_prop', 'all'], true)) {
            $status = 'active';
        }

        $leases = $this->visibleUnitLeases($request)
            ->with([
                'property',
                'unit.leaseDocuments',
                'landlord',
                'landlordBankAccount',
                'tenant',
            ])
            ->orderBy('id')
            ->get()
            ->when($status === 'active', fn ($collection) => $collection->filter(
                fn (UnitLease $lease): bool => $lease->currentLeaseStatus() === 'active'
            ))
            ->when($status === 'inactive', fn ($collection) => $collection->filter(
                fn (UnitLease $lease): bool => in_array($lease->currentLeaseStatus(), ['inactive', 'expired'], true)
            ))
            ->when($status === 'deleted_prop', fn ($collection) => $collection->filter(
                fn (UnitLease $lease): bool => $lease->currentLeaseStatus() === 'deleted_prop'
            ))
            ->sortBy([
                fn (UnitLease $lease): int => (int) $lease->rental_id,
                fn (UnitLease $lease): int => $lease->id,
            ])
            ->values();

        return view('property-details.rental-ids', [
            'leases' => $leases,
            'status' => $status,
        ]);
    }

    public function show(Request $request, Property $property): View|RedirectResponse
    {
        $this->ensureRentalAccess($request, 'property', $property->id);

        $property->load([
            'units' => fn ($query) => $query
                ->orderBy('unit_name')
                ->orderBy('id')
                ->with(['landlord', 'tenant']),
        ]);

        return view('property-details.units', [
            'property' => $property,
            'units' => $property->units,
        ]);
    }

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
