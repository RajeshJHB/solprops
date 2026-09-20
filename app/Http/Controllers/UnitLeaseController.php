<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UnitLeaseUpdateRequest;
use App\Models\JournalType;
use App\Models\Landlord;
use App\Models\Manager;
use App\Models\PropertyManager;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Models\User;
use App\Support\DefaultJournalTypes;
use App\Support\UnitLeaseDocumentUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class UnitLeaseController extends Controller implements HasMiddleware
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

    public function edit(Request $request, UnitLease $unitLease): View
    {
        $this->ensureRentalAccess($request, 'unit_lease', $unitLease->id);
        $unitLease->load(['property', 'unit.leaseDocuments', 'unit.property', 'defaultLines', 'noteLines']);

        $workspace = $this->workspaceForLease($request, $unitLease);
        $formUnit = $this->formUnit($unitLease);
        $leaseMode = 'edit';

        if ($unitLease->property_deleted) {
            $leaseMode = $request->query('lease_mode') === 'edit' ? 'edit' : 'view';
        }

        return view('unit-leases.edit', [
            'lease' => $unitLease,
            'unit' => $formUnit,
            'property' => $unitLease->property ?? $formUnit->property,
            'landlords' => $workspace->landlords()->with('bankAccounts.bank')->orderBy('surname')->get(),
            'managers' => $workspace->managers()->orderBy('name')->get(),
            'tenants' => $workspace->tenants()->orderBy('surname')->get(),
            'utilityProfiles' => $workspace->utilityProfiles()->orderBy('name')->get(),
            'defaultLines' => $unitLease->defaultLines,
            'noteLines' => $unitLease->noteLines,
            'utilityProfileId' => $unitLease->utility_profile_id,
            ...$this->debitAndCreditTypes($workspace),
            'isCurrentRentalRecord' => $unitLease->isCurrentOnUnit(),
            'leaseMode' => $leaseMode,
            'canStartNewFromDeleted' => $unitLease->canStartNewLeaseOnUnit(),
            'existingActiveLease' => $unitLease->existingActiveLeaseForIdentity(),
        ]);
    }

    public function update(UnitLeaseUpdateRequest $request, UnitLease $unitLease, UnitLeaseDocumentUploader $uploader): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit_lease', $unitLease->id);
        $workspace = $this->workspaceForLease($request, $unitLease);

        if ($unitLease->property_deleted) {
            return redirect()
                ->route('property-details.rental-ids', ['status' => 'deleted_prop'])
                ->with('error', 'Deleted lease IDs cannot be reactivated.');
        }

        $landlord = Landlord::query()->findOrFail($request->validated('landlord_id'));
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $tenant = null;
        $tenantId = $request->validated('tenant_id');
        if (filled($tenantId)) {
            $tenant = Tenant::query()->findOrFail($tenantId);
            $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);
        }

        $deactivated = $request->boolean('lease_deactivated');
        $monthToMonth = $request->boolean('month_to_month');
        $keepExistingDeactivation = $unitLease->isCurrentOnUnit() && $unitLease->lease_deactivated;

        if ($keepExistingDeactivation) {
            $deactivated = true;
        }

        $data = [
            'landlord_id' => $landlord->id,
            'landlord_bank_account_id' => $request->validated('landlord_bank_account_id'),
            'tenant_id' => $tenant?->id,
            'for_business' => $request->boolean('for_business'),
            'business_name' => $request->boolean('for_business') ? $request->validated('business_name') : null,
            'lease_start_date' => $request->validated('lease_start_date'),
            'lease_end_date' => $request->validated('lease_end_date'),
            'month_to_month' => $monthToMonth,
            'month_to_month_start_date' => $monthToMonth ? $request->validated('month_to_month_start_date') : null,
            'lease_deactivated' => $deactivated,
            'lease_deactivated_on' => $deactivated
                ? ($keepExistingDeactivation ? $unitLease->lease_deactivated_on : $request->validated('lease_deactivated_on'))
                : null,
            'lease_end_reason' => $deactivated
                ? ($keepExistingDeactivation ? $unitLease->lease_end_reason : $request->validated('lease_end_reason'))
                : null,
        ];

        if ($request->exists('manager_id')) {
            $data['manager_id'] = $this->resolvedManagerId($workspace, $request->validated('manager_id'));
        }
        $data['rental_active'] = Unit::isLeaseActive(
            $data['month_to_month'],
            $data['lease_start_date'] ?? null,
            $data['lease_end_date'] ?? null,
            leaseDeactivated: $data['lease_deactivated'],
            monthToMonthStartDate: $data['month_to_month_start_date'] ?? null,
        );

        $unit = $unitLease->unit;
        $isCurrent = $unitLease->isCurrentOnUnit();

        if ($isCurrent && $unit && $this->wouldConsumeActiveRentalSlot($request->user(), $workspace, $unit, $unit->unit_custom_id, $data['rental_active'])) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Licence limit reached for active lease IDs. Ask a Role Manager to upgrade your licence.');
        }

        if ($isCurrent && $unit) {
            $unit->update($data);
            $uploader->storeMany($unit, $this->uploadedLeaseDocuments($request));
            UnitLease::syncFromUnit($unit->fresh());
            $unitLease = $unitLease->fresh();
        } else {
            $unitLease->update($data);
        }

        $unitLease->assignUtilityProfile(
            filled($request->validated('utility_profile_id'))
                ? (int) $request->validated('utility_profile_id')
                : null
        );

        if ($request->exists('default_lines')) {
            $unitLease->fresh()->syncDefaultLines($request->validated('default_lines') ?? []);
        }

        if ($request->exists('note_lines')) {
            $unitLease->fresh()->syncNoteLines($request->validated('note_lines') ?? []);
        }

        return redirect()
            ->route('property-details.rental-ids')
            ->with('success', 'Lease ID updated.');
    }

    private function workspaceForLease(Request $request, UnitLease $lease): PropertyManager
    {
        $workspace = PropertyManager::query()->findOrFail($lease->property_manager_id);

        if ($this->canBypassRentalScope($request)) {
            return $workspace;
        }

        $active = $this->requireActiveRentalScope($request)->workspace();

        abort_unless($active !== null && (int) $active->id === (int) $workspace->id, 404);

        return $workspace;
    }

    private function formUnit(UnitLease $lease): Unit
    {
        $unit = $lease->unit;

        if (! $unit) {
            $unit = new Unit([
                'property_manager_id' => $lease->property_manager_id,
                'property_id' => $lease->property_id,
                'unit_name' => $lease->archived_unit_name,
                'unit_address' => $lease->archived_unit_address,
            ]);

            if ($lease->property) {
                $unit->setRelation('property', $lease->property);
            }

            $unit->setRelation('leaseDocuments', collect());

            return $lease->overlayOnto($unit);
        }

        if (! $lease->isCurrentOnUnit()) {
            $overlay = $unit->replicate();
            $overlay->id = $unit->id;
            $overlay->exists = true;
            $overlay->setRelation('property', $unit->property);
            $overlay->setRelation('leaseDocuments', collect());

            return $lease->overlayOnto($overlay);
        }

        $unit->loadMissing(['property', 'leaseDocuments']);

        return $lease->overlayOnto($unit);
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
        Unit $unit,
        ?string $incomingRentalId,
        bool $incomingActive,
    ): bool {
        if (! $incomingActive || ! filled($incomingRentalId)) {
            return false;
        }

        $alreadyCounted = $unit->unit_custom_id === $incomingRentalId
            && $unit->rental_active
            && ! $unit->lease_deactivated;

        if ($alreadyCounted) {
            return false;
        }

        return ! $user->canAddActiveRental($portfolio);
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
}
