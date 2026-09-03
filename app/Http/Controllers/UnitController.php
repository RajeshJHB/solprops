<?php

namespace App\Http\Controllers;

use App\Enums\LeaseEndReason;
use App\Enums\UnitConfiguration;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UnitDeactivateRequest;
use App\Http\Requests\UnitStoreRequest;
use App\Http\Requests\UnitUpdateRequest;
use App\Models\Landlord;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Support\ActiveRentalScope;
use App\Support\PropertyInventoryRemover;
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
        $propertyId = $request->integer('property_id') ?: null;

        if (! $propertyId) {
            return redirect()
                ->route('property-details.index')
                ->with('error', 'Open Property Details and choose a property first.');
        }

        $property = Property::query()->findOrFail($propertyId);
        $this->ensureRentalAccess($request, 'property', $property->id);
        $workspace = $this->workspaceForProperty($request, $property);

        if ($property->unit_configuration === UnitConfiguration::Single && $property->units()->exists()) {
            return redirect()
                ->route('units.edit', $property->units()->first())
                ->with('error', 'This single-unit property already has its unit. Edit it instead.');
        }

        return view('units.create', [
            'property' => $property,
            'properties' => collect([$property]),
            'landlords' => $workspace->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'tenants' => $workspace->tenants()->orderBy('surname')->get(),
            'selectedPropertyId' => $property->id,
            'lockProperty' => true,
        ]);
    }

    public function store(UnitStoreRequest $request, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $data = $request->safe()->only([
            'property_id',
            'landlord_id',
            'landlord_bank_account_id',
            'tenant_id',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'month_to_month_start_date',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        $property = Property::query()->findOrFail($data['property_id']);
        $this->ensureRentalAccess($request, 'property', $property->id);
        $portfolio = $this->workspaceForProperty($request, $property);
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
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

        $data['property_manager_id'] = $property->property_manager_id;
        $data['month_to_month'] = $request->boolean('month_to_month');
        $data['lease_deactivated'] = $request->boolean('lease_deactivated');
        if (! $data['month_to_month']) {
            $data['month_to_month_start_date'] = null;
        }
        if (! $data['lease_deactivated']) {
            $data['lease_deactivated_on'] = null;
            $data['lease_end_reason'] = null;
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
            monthToMonthStartDate: $data['month_to_month_start_date'] ?? null,
        );
        $data['unit_custom_id'] = Unit::resolveRentalId(
            $property->property_manager_id,
            $data['rental_active'],
            $data['lease_deactivated'],
        );

        if ($this->wouldConsumeActiveRentalSlot($portfolio, null, $data['unit_custom_id'], $data['rental_active'])) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Licence limit reached for active rental IDs. Ask a Role Manager to upgrade your licence.');
        }

        $unit = Unit::query()->create($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
        UnitLease::syncFromUnit($unit);

        $scope = $this->rentalScope($request);
        if (! $scope->isEmpty()) {
            $this->attachSyncedLease($scope, $unit);
        }

        return redirect()
            ->route($this->afterSaveRoute($property), $this->afterSaveParameters($property, $unit))
            ->with('success', 'Unit saved.');
    }

    public function show(Request $request, Unit $unit): View
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $unit->load(['property', 'landlord', 'landlordBankAccount.bank', 'tenant', 'leaseDocuments']);

        return view('units.show', compact('unit'));
    }

    public function edit(Request $request, Unit $unit): View
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);
        $unit->load(['property', 'leaseDocuments']);
        $portfolio = $this->workspaceForProperty($request, $unit->property);

        $leaseMode = (string) ($request->query('lease_mode') ?: $request->session()->pull('lease_mode', 'view'));

        if ($unit->isLeaseLocked()) {
            $leaseMode = 'view';
        } elseif ($unit->isBlankLease() && ! in_array($leaseMode, ['renew', 'new', 'edit'], true)) {
            $leaseMode = 'new';
        } elseif (! in_array($leaseMode, ['renew', 'new', 'edit'], true)) {
            $leaseMode = 'view';
        }

        return view('units.edit', [
            'unit' => $unit,
            'property' => $unit->property,
            'properties' => collect([$unit->property]),
            'landlords' => $portfolio->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'tenants' => $portfolio->tenants()->orderBy('surname')->get(),
            'lockProperty' => true,
            'leaseMode' => $leaseMode,
        ]);
    }

    public function update(UnitUpdateRequest $request, Unit $unit, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);
        $portfolio = $this->workspaceForProperty($request, $unit->property);

        $data = $request->safe()->only([
            'landlord_id',
            'landlord_bank_account_id',
            'tenant_id',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'month_to_month_start_date',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        // Keep the unit on its original property from Property Details flow.
        $data['property_id'] = $unit->property_id;

        $property = Property::query()->findOrFail($data['property_id']);
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);

        $renewing = $request->boolean('renewing');
        if ($renewing) {
            $data['tenant_id'] = $unit->tenant_id;
            $data['lease_deactivated'] = false;
            $data['lease_deactivated_on'] = null;
            $data['lease_end_reason'] = null;
        }

        $tenant = null;
        if (! empty($data['tenant_id'])) {
            $tenant = Tenant::query()->findOrFail($data['tenant_id']);
            $this->ensurePortfolioOwns($portfolio, $tenant->property_manager_id);
        }

        $data['month_to_month'] = $request->boolean('month_to_month');
        $data['lease_deactivated'] = $request->boolean('lease_deactivated') && ! $renewing;
        if (! $data['month_to_month']) {
            $data['month_to_month_start_date'] = null;
        }
        if (! $data['lease_deactivated']) {
            $data['lease_deactivated_on'] = null;
            $data['lease_end_reason'] = null;
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
            monthToMonthStartDate: $data['month_to_month_start_date'] ?? null,
        );
        $data['unit_custom_id'] = Unit::resolveRentalId(
            $property->property_manager_id,
            $data['rental_active'],
            $data['lease_deactivated'],
            $renewing ? null : $unit->unit_custom_id,
        );

        $previousRentalId = $unit->unit_custom_id;
        if (filled($previousRentalId) && $previousRentalId !== $data['unit_custom_id']) {
            UnitLease::syncFromUnit($unit);
        }

        if ($this->wouldConsumeActiveRentalSlot($portfolio, $unit, $data['unit_custom_id'], $data['rental_active'])) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Licence limit reached for active rental IDs. Ask a Role Manager to upgrade your licence.');
        }

        $unit->update($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
        UnitLease::syncFromUnit($unit->fresh());

        $scope = $this->rentalScope($request);
        if (! $scope->isEmpty()) {
            $this->attachSyncedLease($scope, $unit->fresh());
        }

        if (filled($previousRentalId) && filled($data['unit_custom_id']) && $previousRentalId !== $data['unit_custom_id']) {
            RentalPortfolio::propagateSuccessorRentalId(
                $portfolio->id,
                (string) $previousRentalId,
                (string) $data['unit_custom_id'],
            );
        }

        $unit->load('property');

        return redirect()
            ->route($this->afterSaveRoute($unit->property), $this->afterSaveParameters($unit->property, $unit))
            ->with('success', $renewing ? 'Lease renewed.' : 'Unit updated.');
    }

    public function destroy(Request $request, Unit $unit, PropertyInventoryRemover $remover): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $property = $unit->property;
        $propertyDeleted = $remover->removeUnit($unit);

        if ($propertyDeleted) {
            return redirect()
                ->route('properties.index')
                ->with('success', 'Unit and property deleted. Rental IDs were kept as Deleted Prop.');
        }

        return redirect()
            ->route('property-details.show', $property)
            ->with('success', 'Unit deleted. Rental IDs were kept as Deleted Prop.');
    }

    public function startNewLease(Request $request, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        if (! $unit->canStartOrRenewLease()) {
            return redirect()
                ->route('units.edit', $unit)
                ->with('error', 'Deactivate the current lease before starting a new lease.');
        }

        UnitLease::syncFromUnit($unit);
        $unit->startNewLease();

        return redirect()
            ->route('units.edit', ['unit' => $unit, 'lease_mode' => 'new'])
            ->with('lease_mode', 'new')
            ->with('success', 'Ready for a new lease. Choose the tenant and dates, then save.');
    }

    public function deactivate(UnitDeactivateRequest $request, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $reason = LeaseEndReason::from($request->validated('lease_end_reason'));
        $unit->deactivateLease($request->validated('lease_deactivated_on'), $reason);
        UnitLease::syncFromUnit($unit->fresh());
        $unit->load('property');

        return redirect()
            ->route($this->afterSaveRoute($unit->property), $this->afterSaveParameters($unit->property, $unit))
            ->with('success', 'Lease deactivated.');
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

    private function attachSyncedLease(ActiveRentalScope $scope, Unit $unit): void
    {
        $lease = UnitLease::query()
            ->where('unit_id', $unit->id)
            ->where('rental_id', $unit->unit_custom_id)
            ->first();

        if ($lease) {
            $scope->attachUnitLease($lease);
        }
    }

    private function wouldConsumeActiveRentalSlot(
        PropertyManager $portfolio,
        ?Unit $unit,
        ?string $incomingRentalId,
        bool $incomingActive,
    ): bool {
        if (! $incomingActive || ! filled($incomingRentalId)) {
            return false;
        }

        $alreadyCounted = $unit
            && $unit->unit_custom_id === $incomingRentalId
            && $unit->rental_active
            && ! $unit->lease_deactivated;

        if ($alreadyCounted) {
            return false;
        }

        return ! $portfolio->canAddActiveRental();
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
