<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Enums\LeaseEndReason;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UnitDeactivateRequest;
use App\Http\Requests\UnitDeleteLeaseRequest;
use App\Http\Requests\UnitLeaseUtilityProfileUpdateRequest;
use App\Http\Requests\UnitStoreRequest;
use App\Http\Requests\UnitUpdateRequest;
use App\Models\JournalType;
use App\Models\Landlord;
use App\Models\Manager;
use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\RentalPortfolio;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
use App\Models\UtilityProfile;
use App\Support\ActiveRentalScope;
use App\Support\DefaultJournalTypes;
use App\Support\LeaseScreenReturn;
use App\Support\PropertyInventoryRemover;
use App\Support\UnitLeaseDocumentUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Collection;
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
        $workspace = $this->workspaceForProperty($request, $property);

        return view('units.create', [
            'property' => $property,
            'properties' => collect([$property]),
            'landlords' => $workspace->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'managers' => $workspace->managers()->orderBy('name')->get(),
            'tenants' => $workspace->tenants()->orderBy('surname')->get(),
            'utilityProfiles' => $workspace->utilityProfiles()->orderBy('name')->get(),
            'defaultLines' => collect(),
            'noteLines' => collect(),
            ...$this->debitAndCreditTypes($workspace),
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
            'for_business',
            'business_name',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'month_to_month_start_date',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        $property = Property::query()->findOrFail($data['property_id']);
        $portfolio = $this->workspaceForProperty($request, $property);
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);
        $data['manager_id'] = $this->resolvedManagerId($portfolio, $request->validated('manager_id'));

        $tenant = null;
        if (! empty($data['tenant_id'])) {
            $tenant = Tenant::query()->findOrFail($data['tenant_id']);
            $this->ensurePortfolioOwns($portfolio, $tenant->property_manager_id);
        }

        $data['property_manager_id'] = $property->property_manager_id;
        $data['month_to_month'] = $request->boolean('month_to_month');
        $data['for_business'] = $request->boolean('for_business');
        $data['lease_deactivated'] = $request->boolean('lease_deactivated');
        if (! $data['month_to_month']) {
            $data['month_to_month_start_date'] = null;
        }
        if (! $data['for_business']) {
            $data['business_name'] = null;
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

        if ($this->wouldConsumeActiveRentalSlot($request->user(), $portfolio, null, $data['unit_custom_id'], $data['rental_active'])) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Licence limit reached for active lease IDs. Ask a Role Manager to upgrade your licence.');
        }

        $unit = Unit::query()->create($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
        UnitLease::syncFromUnit($unit);
        $this->assignUtilityProfile($unit, $request->validated('utility_profile_id'));
        $this->persistDefaultLines($unit, $request->validated('default_lines') ?? []);
        $this->persistNoteLines($unit, $request->validated('note_lines') ?? []);

        $scope = $this->rentalScope($request);
        if (! $scope->isEmpty()) {
            $this->attachSyncedLease($scope, $unit);
        }

        return redirect()
            ->route('units.edit', $unit)
            ->with('success', 'Unit saved.');
    }

    public function edit(Request $request, Unit $unit): View
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);
        $unit->load(['property', 'leaseDocuments']);
        $portfolio = $this->workspaceForUnit($request, $unit);
        $lease = $unit->currentLease();
        $lease?->load(['defaultLines', 'noteLines']);

        $leaseMode = (string) ($request->query('lease_mode') ?: $request->session()->pull('lease_mode', 'view'));

        if (! in_array($leaseMode, ['renew', 'new', 'edit'], true)) {
            $leaseMode = 'view';
        }

        $from = LeaseScreenReturn::fromRequest($request);

        return view('units.edit', [
            'unit' => $unit,
            'property' => $unit->property,
            'properties' => collect([$unit->property]),
            'landlords' => $portfolio->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'managers' => $portfolio->managers()->orderBy('name')->get(),
            'tenants' => $portfolio->tenants()->orderBy('surname')->get(),
            'utilityProfiles' => $portfolio->utilityProfiles()->orderBy('name')->get(),
            'defaultLines' => $lease?->defaultLines ?? collect(),
            'noteLines' => $lease?->noteLines ?? collect(),
            ...$this->debitAndCreditTypes($portfolio),
            'lockProperty' => true,
            'leaseMode' => $leaseMode,
            'lease' => $lease,
            'from' => $from,
            'backUrl' => LeaseScreenReturn::backUrl($from),
            'existingActiveLease' => $unit->existingActiveLeaseForIdentity(),
        ]);
    }

    public function update(UnitUpdateRequest $request, Unit $unit, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);
        $portfolio = $this->workspaceForUnit($request, $unit);

        $data = $request->safe()->only([
            'landlord_id',
            'landlord_bank_account_id',
            'tenant_id',
            'for_business',
            'business_name',
            'lease_start_date',
            'lease_end_date',
            'month_to_month',
            'month_to_month_start_date',
            'lease_deactivated',
            'lease_deactivated_on',
        ]);

        // Keep the unit on its original property from Property Details flow.
        $data['property_id'] = $unit->property_id;
        $landlord = Landlord::query()->findOrFail($data['landlord_id']);
        $this->ensurePortfolioOwns($portfolio, $landlord->property_manager_id);

        if ($request->exists('manager_id')) {
            $data['manager_id'] = $this->resolvedManagerId($portfolio, $request->validated('manager_id'));
        }

        $renewing = $request->boolean('renewing');
        if ($renewing) {
            $data['tenant_id'] = $unit->tenant_id;
        }

        $tenant = null;
        if (! empty($data['tenant_id'])) {
            $tenant = Tenant::query()->findOrFail($data['tenant_id']);
            $this->ensurePortfolioOwns($portfolio, $tenant->property_manager_id);
        }

        $data['month_to_month'] = $request->boolean('month_to_month');
        if (! $data['month_to_month']) {
            $data['month_to_month_start_date'] = null;
        }

        $data['for_business'] = $request->boolean('for_business');
        if (! $data['for_business']) {
            $data['business_name'] = null;
        }

        if ($renewing) {
            $data['lease_deactivated'] = false;
            $data['lease_deactivated_on'] = null;
            $data['lease_end_reason'] = null;
        } elseif ($unit->lease_deactivated) {
            $data['lease_deactivated'] = true;
            $data['lease_deactivated_on'] = $unit->lease_deactivated_on;
            $data['lease_end_reason'] = $unit->lease_end_reason;
        } else {
            $data['lease_deactivated'] = $request->boolean('lease_deactivated');
            if (! $data['lease_deactivated']) {
                $data['lease_deactivated_on'] = null;
                $data['lease_end_reason'] = null;
            }
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
            monthToMonthStartDate: $data['month_to_month_start_date'] ?? null,
        );

        $rentalIdAction = $request->string('rental_id_action')->toString();
        $existingRentalId = $unit->unit_custom_id;

        if ($rentalIdAction === 'new') {
            $existingRentalId = null;
        } elseif ($rentalIdAction === 'keep') {
            $existingRentalId = $unit->unit_custom_id;
        } elseif ($renewing) {
            $existingRentalId = null;
        }

        $data['unit_custom_id'] = Unit::resolveRentalId(
            $unit->property_manager_id,
            $data['rental_active'],
            $data['lease_deactivated'],
            $existingRentalId,
        );

        $previousRentalId = $unit->unit_custom_id;
        if (filled($previousRentalId) && filled($data['unit_custom_id']) && $previousRentalId !== $data['unit_custom_id']) {
            $alreadySnapshotted = UnitLease::query()
                ->where('property_manager_id', $unit->property_manager_id)
                ->where('rental_id', $previousRentalId)
                ->exists();

            if (! $alreadySnapshotted) {
                UnitLease::syncFromUnit($unit);
            }
        }

        if ($this->wouldConsumeActiveRentalSlot($request->user(), $portfolio, $unit, $data['unit_custom_id'], $data['rental_active'])) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Licence limit reached for active lease IDs. Ask a Role Manager to upgrade your licence.');
        }

        $unit->update($data);
        $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
        UnitLease::syncFromUnit($unit->fresh());
        $this->assignUtilityProfile($unit->fresh(), $request->validated('utility_profile_id'));

        if ($request->exists('default_lines')) {
            $this->persistDefaultLines($unit->fresh(), $request->validated('default_lines') ?? []);
        }

        if ($request->exists('note_lines')) {
            $this->persistNoteLines($unit->fresh(), $request->validated('note_lines') ?? []);
        }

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
            ->route('units.edit', $this->leaseScreenRoute($request, $unit))
            ->with('success', $renewing ? 'Lease renewed.' : 'Unit updated.');
    }

    public function destroy(Request $request, Unit $unit, PropertyInventoryRemover $remover): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $remover->removeUnit($unit);

        return redirect()
            ->route('property-details.index')
            ->with('success', 'Property deleted. Lease IDs were kept as Deleted.');
    }

    public function startNewLease(Request $request, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        if (! $unit->canStartOrRenewLease()) {
            return redirect()
                ->route('units.edit', $this->leaseScreenRoute($request, $unit))
                ->with('error', 'Deactivate the current lease before starting a new lease.');
        }

        UnitLease::syncFromUnit($unit);
        $unit->startNewLease($request->boolean('new_rental_id'));

        return redirect()
            ->route('units.edit', $this->leaseScreenRoute($request, $unit, ['lease_mode' => 'new']))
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
            ->route('units.edit', $this->leaseScreenRoute($request, $unit))
            ->with('success', 'Lease deactivated.');
    }

    public function deleteLease(UnitDeleteLeaseRequest $request, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);

        $rentalId = $unit->unit_custom_id;
        $unit->deleteCurrentLease();
        $unit->load('property');

        return redirect()
            ->route('units.edit', $this->leaseScreenRoute($request, $unit))
            ->with('success', 'Lease ID '.$rentalId.' was marked Deleted and cannot be reactivated.');
    }

    public function updateUtilityProfile(UnitLeaseUtilityProfileUpdateRequest $request, Unit $unit): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit', $unit->id);
        $workspace = $this->workspaceForUnit($request, $unit);

        abort_unless(filled($unit->unit_custom_id), 422, 'Save the lease before assigning a utility profile.');

        $profileId = $request->validated('utility_profile_id');

        if (filled($profileId)) {
            $profile = UtilityProfile::query()->findOrFail((int) $profileId);
            $this->ensurePortfolioOwns($workspace, $profile->property_manager_id);
        }

        UnitLease::syncFromUnit($unit);
        $this->assignUtilityProfile($unit, $profileId);

        if ($request->exists('default_lines')) {
            $this->persistDefaultLines($unit, $request->validated('default_lines') ?? []);
        }

        if ($request->exists('note_lines')) {
            $this->persistNoteLines($unit, $request->validated('note_lines') ?? []);
        }

        return redirect()
            ->route('units.edit', $this->leaseScreenRoute($request, $unit))
            ->with('success', $request->boolean('save_defaults') ? 'Defaults saved.' : 'Utility profile saved.');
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

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function leaseScreenRoute(Request $request, Unit $unit, array $parameters = []): array
    {
        return LeaseScreenReturn::withQuery(
            LeaseScreenReturn::fromRequest($request),
            ['unit' => $unit, ...$parameters],
        );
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

    private function assignUtilityProfile(Unit $unit, mixed $profileId): void
    {
        if (! filled($unit->unit_custom_id)) {
            return;
        }

        UnitLease::query()
            ->where('property_manager_id', $unit->property_manager_id)
            ->where('rental_id', $unit->unit_custom_id)
            ->update(['utility_profile_id' => filled($profileId) ? (int) $profileId : null]);
    }

    private function persistDefaultLines(Unit $unit, mixed $lines): void
    {
        if (! filled($unit->unit_custom_id)) {
            return;
        }

        $lease = UnitLease::query()
            ->where('property_manager_id', $unit->property_manager_id)
            ->where('rental_id', $unit->unit_custom_id)
            ->first();

        $lease?->syncDefaultLines(is_array($lines) ? $lines : []);
    }

    private function persistNoteLines(Unit $unit, mixed $lines): void
    {
        if (! filled($unit->unit_custom_id)) {
            return;
        }

        $lease = UnitLease::query()
            ->where('property_manager_id', $unit->property_manager_id)
            ->where('rental_id', $unit->unit_custom_id)
            ->first();

        $lease?->syncNoteLines(is_array($lines) ? $lines : []);
    }

    private function resolvedManagerId(PropertyManager $workspace, mixed $managerId): ?int
    {
        if (! filled($managerId)) {
            return null;
        }

        $manager = Manager::query()->findOrFail((int) $managerId);
        $this->ensurePortfolioOwns($workspace, $manager->property_manager_id);

        return $manager->id;
    }

    /**
     * @return array{debitTypes: Collection<int, JournalType>, creditTypes: Collection<int, JournalType>}
     */
    private function debitAndCreditTypes(PropertyManager $workspace): array
    {
        DefaultJournalTypes::ensureFor($workspace);

        $types = $workspace->journalTypes()
            ->whereNull('utility_profile_id')
            ->whereIn('kind', [JournalKind::Debit, JournalKind::Credit])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return [
            'debitTypes' => $types->where('kind', JournalKind::Debit)->values(),
            'creditTypes' => $types->where('kind', JournalKind::Credit)->values(),
        ];
    }

    private function wouldConsumeActiveRentalSlot(
        User $user,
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

        return ! $user->canAddActiveRental($portfolio);
    }
}
