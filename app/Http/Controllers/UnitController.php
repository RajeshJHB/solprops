<?php

namespace App\Http\Controllers;

use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UnitStoreRequest;
use App\Http\Requests\UnitUpdateRequest;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\UnitLeaseDocumentUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class UnitController extends Controller implements HasMiddleware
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

    public function index(): RedirectResponse
    {
        return redirect()->route('property-details.index');
    }

    public function create(Request $request): View|RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $propertyId = $request->integer('property_id') ?: null;

        if (! $propertyId) {
            return redirect()
                ->route('property-details.index')
                ->with('error', 'Open Property Details and choose a property first.');
        }

        $property = Property::query()->findOrFail($propertyId);
        $this->ensurePortfolioOwns($portfolio, $property->property_manager_id);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('units.edit', $property->units()->first())
                ->with('error', 'This single-unit property already has its unit. Edit it instead.');
        }

        return view('units.create', [
            'property' => $property,
            'properties' => collect([$property]),
            'landlords' => $portfolio->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'tenants' => $portfolio->tenants()->orderBy('surname')->get(),
            'selectedPropertyId' => $property->id,
            'lockProperty' => true,
        ]);
    }

    public function store(UnitStoreRequest $request, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $data = $request->safe()->only([
            'property_id',
            'landlord_id',
            'landlord_bank_account_id',
            'tenant_id',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        $property = Property::query()->findOrFail($data['property_id']);
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
        $this->ensurePortfolioOwns($portfolio, $property->property_manager_id);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('property-details.show', $property)
                ->with('error', 'Single-unit properties can only have one unit.');
        }

        $tenant = null;
        if (! empty($data['tenant_id'])) {
            $tenant = Tenant::query()->findOrFail($data['tenant_id']);
            $this->ensurePortfolioOwns($portfolio, $tenant->property_manager_id);
        }

        $data['property_manager_id'] = $portfolio->id;
        $data['month_to_month'] = $request->boolean('month_to_month');
        $data['lease_deactivated'] = $request->boolean('lease_deactivated');
        if ($data['lease_deactivated']) {
            $data['month_to_month'] = false;
        } else {
            $data['lease_deactivated_on'] = null;
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
        );
        $data['unit_custom_id'] = Unit::resolveRentalId(
            $portfolio->id,
            $data['rental_active'],
            $data['lease_deactivated'],
        );

        $unit = Unit::query()->create($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));

        return redirect()
            ->route($this->afterSaveRoute($property), $this->afterSaveParameters($property, $unit))
            ->with('success', 'Unit saved.');
    }

    public function show(Request $request, Unit $unit): View
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $unit->property_manager_id);

        $unit->load(['property', 'landlord', 'landlordBankAccount.bank', 'tenant', 'leaseDocuments']);

        return view('units.show', compact('unit'));
    }

    public function edit(Request $request, Unit $unit): View
    {
        $portfolio = $this->portfolio($request);
        $this->ensurePortfolioOwns($portfolio, $unit->property_manager_id);

        $unit->load(['property', 'leaseDocuments']);

        return view('units.edit', [
            'unit' => $unit,
            'property' => $unit->property,
            'properties' => collect([$unit->property]),
            'landlords' => $portfolio->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'tenants' => $portfolio->tenants()->orderBy('surname')->get(),
            'lockProperty' => true,
        ]);
    }

    public function update(UnitUpdateRequest $request, Unit $unit, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $this->ensurePortfolioOwns($portfolio, $unit->property_manager_id);

        $data = $request->safe()->only([
            'landlord_id',
            'landlord_bank_account_id',
            'tenant_id',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        // Keep the unit on its original property from Property Details flow.
        $data['property_id'] = $unit->property_id;

        $property = Property::query()->findOrFail($data['property_id']);
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);

        $tenant = null;
        if (! empty($data['tenant_id'])) {
            $tenant = Tenant::query()->findOrFail($data['tenant_id']);
            $this->ensurePortfolioOwns($portfolio, $tenant->property_manager_id);
        }

        $data['month_to_month'] = $request->boolean('month_to_month');
        $data['lease_deactivated'] = $request->boolean('lease_deactivated');
        if ($data['lease_deactivated']) {
            $data['month_to_month'] = false;
        } else {
            $data['lease_deactivated_on'] = null;
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
        );
        $data['unit_custom_id'] = Unit::resolveRentalId(
            $portfolio->id,
            $data['rental_active'],
            $data['lease_deactivated'],
            $unit->unit_custom_id,
        );

        $unit->update($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
        $unit->load('property');

        return redirect()
            ->route($this->afterSaveRoute($unit->property), $this->afterSaveParameters($unit->property, $unit))
            ->with('success', 'Unit updated.');
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $unit->property_manager_id);

        $property = $unit->property;
        $unit->load('leaseDocuments');
        $unit->deleteLeaseDocuments();
        $unit->delete();

        return redirect()
            ->route('property-details.show', $property)
            ->with('success', 'Unit deleted.');
    }

    /**
     * @return list<UploadedFile>
     */
    private function uploadedLeaseDocuments(Request $request): array
    {
        $files = $request->file('lease_documents', []);

        if ($files instanceof UploadedFile) {
            $files = [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            function (mixed $file): bool {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    return false;
                }

                $pathname = $file->getPathname();

                return is_string($pathname) && $pathname !== '' && is_file($pathname);
            }
        ));
    }

    private function afterSaveRoute(Property $property): string
    {
        return $property->unit_configuration === UnitConfiguration::Single
            ? 'units.show'
            : 'property-details.show';
    }

    /**
     * @return array<string, mixed>|Property|Unit
     */
    private function afterSaveParameters(Property $property, Unit $unit): array|Property|Unit
    {
        return $property->unit_configuration === UnitConfiguration::Single
            ? $unit
            : $property;
    }
}
