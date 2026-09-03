<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Models\Property;
use App\Models\UnitLease;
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
        $scope = $this->rentalScope($request);
        $unitIds = $scope->unitIds();
        $unrestricted = $this->canBypassRentalScope($request);

        $properties = $this->visibleProperties($request)
            ->with([
                'units' => fn ($query) => $unrestricted
                    ? $query->orderBy('unit_name')->orderBy('id')->with(['landlord', 'tenant'])
                    : $query
                        ->whereIn('id', $unitIds->isEmpty() ? [0] : $unitIds->all())
                        ->orderBy('unit_name')
                        ->orderBy('id')
                        ->with(['landlord', 'tenant']),
            ])
            ->withCount([
                'units' => fn ($query) => $unrestricted
                    ? $query
                    : $query->whereIn('id', $unitIds->isEmpty() ? [0] : $unitIds->all()),
            ])
            ->orderBy('building_name')
            ->get();

        return view('property-details.index', [
            'singleUnitProperties' => $properties
                ->filter(fn (Property $property): bool => $property->unit_configuration === UnitConfiguration::Single)
                ->values(),
            'multipleUnitProperties' => $properties
                ->filter(fn (Property $property): bool => $property->unit_configuration === UnitConfiguration::Multiple)
                ->values(),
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

        $scope = $this->rentalScope($request);
        $unitIds = $scope->unitIds();
        $unrestricted = $this->canBypassRentalScope($request);

        // Single-unit buildings open the lease editor directly.
        if ($property->unit_configuration === UnitConfiguration::Single) {
            $unit = $unrestricted
                ? $property->units()->first()
                : $property->units()
                    ->whereIn('id', $unitIds->isEmpty() ? [0] : $unitIds->all())
                    ->first();

            if ($unit) {
                return redirect()->route('units.edit', $unit);
            }

            return redirect()->route('property-details.index')
                ->with('error', 'No rental ID from your active portfolio is linked to this property.');
        }

        // Multiple-unit buildings show all units for building setup once the
        // property is in the active portfolio (via placeholder or real leases).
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
}
