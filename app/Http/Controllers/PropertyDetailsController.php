<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Models\Property;
use App\Models\Unit;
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
        $portfolio = $this->portfolio($request);

        $properties = $portfolio->properties()
            ->with([
                'units' => fn ($query) => $query
                    ->orderBy('unit_name')
                    ->orderBy('id')
                    ->with(['landlord', 'tenant']),
            ])
            ->withCount('units')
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
        $portfolio = $this->portfolio($request);

        $status = $request->string('status')->toString();
        if (! in_array($status, ['active', 'inactive', 'all'], true)) {
            $status = 'active';
        }

        $leases = UnitLease::query()
            ->where('property_manager_id', $portfolio->id)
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
                fn (UnitLease $lease): bool => $lease->currentLeaseStatus() !== 'active'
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
        $this->ensurePortfolioOwns($this->portfolio($request), $property->property_manager_id);

        // Single-unit buildings open the lease editor directly.
        if ($property->unit_configuration === UnitConfiguration::Single) {
            $unit = $property->units()->first();

            if ($unit) {
                return redirect()->route('units.edit', $unit);
            }

            return redirect()->route('units.create', ['property_id' => $property->id]);
        }

        // Multiple-unit buildings always show the full units list.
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
