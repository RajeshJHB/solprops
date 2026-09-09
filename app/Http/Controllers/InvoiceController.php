<?php

namespace App\Http\Controllers;

use App\Actions\IssueInvoice;
use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\InvoiceStoreRequest;
use App\Http\Requests\InvoiceUtilityProfileUpdateRequest;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalType;
use App\Models\UnitLease;
use App\Models\UtilityProfile;
use App\Support\DefaultJournalTypes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InvoiceController extends Controller implements HasMiddleware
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

    public function create(Request $request): View
    {
        return $this->form($request);
    }

    public function edit(Request $request, Invoice $invoice): View
    {
        $this->ensureRentalAccess($request, 'unit_lease', $invoice->unit_lease_id);

        return $this->form($request, $invoice->load(['journalEntries.journalType']));
    }

    public function store(InvoiceStoreRequest $request, IssueInvoice $issueInvoice): RedirectResponse
    {
        $lease = $this->visibleUnitLeases($request)
            ->with(['tenant.people', 'landlord', 'landlordBankAccount.bank', 'property', 'unit'])
            ->findOrFail($request->validated('unit_lease_id'));

        $invoice = $issueInvoice($lease, $request->validated(), $request->user());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice created.');
    }

    public function update(InvoiceStoreRequest $request, Invoice $invoice, IssueInvoice $issueInvoice): RedirectResponse
    {
        $this->ensureRentalAccess($request, 'unit_lease', $invoice->unit_lease_id);

        abort_unless((int) $request->validated('unit_lease_id') === (int) $invoice->unit_lease_id, 404);

        $lease = $this->visibleUnitLeases($request)
            ->with(['tenant.people', 'landlord', 'landlordBankAccount.bank', 'property', 'unit'])
            ->findOrFail($invoice->unit_lease_id);

        $invoice = $issueInvoice($lease, $request->validated(), $request->user(), $invoice);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice updated.');
    }

    public function updateUtilityProfile(InvoiceUtilityProfileUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $lease = $this->visibleUnitLeases($request)
            ->findOrFail($request->validated('unit_lease_id'));

        $profileId = $request->validated('utility_profile_id');
        $lease->assignUtilityProfile(filled($profileId) ? (int) $profileId : null);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('invoices.create', [
                'unit_lease_id' => $lease->id,
                'status' => $this->leaseStatusFilter($request),
            ])
            ->with('success', 'Utility profile saved.');
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $this->ensureRentalAccess($request, 'unit_lease', $invoice->unit_lease_id);

        return view('invoices.show', [
            'invoice' => $invoice->load(['journalEntries.journalType', 'unitLease.property', 'unitLease.unit', 'unitLease.tenant', 'unitLease.landlord']),
        ]);
    }

    /**
     * @return Collection<int, UnitLease>
     */
    private function invoiceableLeases(Request $request, string $status): Collection
    {
        $leases = $this->visibleUnitLeases($request)
            ->with(['property', 'unit', 'landlord', 'tenant', 'utilityProfile', 'defaultLines'])
            ->orderBy('rental_id')
            ->orderBy('id')
            ->get();

        if ($status === 'all') {
            return $leases;
        }

        return $leases
            ->filter(function (UnitLease $lease) use ($status): bool {
                $current = $lease->currentLeaseStatus();

                return $status === 'active'
                    ? $current === 'active'
                    : $current !== 'active';
            })
            ->values();
    }

    /**
     * @param  Collection<int, UnitLease>  $leases
     */
    private function selectedLease(Request $request, Collection $leases): ?UnitLease
    {
        $selectedId = $request->integer('unit_lease_id') ?: (int) old('unit_lease_id');

        if ($selectedId > 0) {
            return $leases->firstWhere('id', $selectedId);
        }

        return $leases->count() === 1 ? $leases->first() : null;
    }

    private function leaseStatusFilter(Request $request): string
    {
        $status = $request->string('status')->toString();

        return in_array($status, ['active', 'inactive', 'all'], true) ? $status : 'active';
    }

    private function form(Request $request, ?Invoice $editingInvoice = null): View
    {
        $status = $this->leaseStatusFilter($request);
        $leases = $this->invoiceableLeases($request, $status);
        $selectedLease = $editingInvoice
            ? $this->visibleUnitLeases($request)
                ->with(['property', 'unit', 'landlord', 'tenant', 'utilityProfile', 'propertyManager'])
                ->findOrFail($editingInvoice->unit_lease_id)
            : $this->selectedLease($request, $leases);

        if ($selectedLease && $leases->firstWhere('id', $selectedLease->id) === null) {
            $leases = $leases->prepend($selectedLease)->values();
        }

        $debitTypes = collect();
        $creditTypes = collect();
        $utilityTypes = collect();
        $utilityProfiles = collect();
        $utilityProfilesPayload = [];
        $utilityProfile = null;
        $lastInvoice = null;
        $previousInvoices = [];
        $seededUtilityLines = [];
        $seededJournalLines = [];
        $previousReadingsBySlug = [];
        $depositRequired = 0.0;
        $depositPaid = 0.0;
        $openingBalance = 0.0;

        if ($selectedLease) {
            DefaultJournalTypes::ensureFor($selectedLease->propertyManager);
            $types = $selectedLease->propertyManager->journalTypes()
                ->with('tariffBands')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
            $debitTypes = $types->where('kind', JournalKind::Debit)->whereNull('utility_profile_id')->values();
            $creditTypes = $types->where('kind', JournalKind::Credit)->whereNull('utility_profile_id')->values();
            $utilityProfiles = $selectedLease->propertyManager->utilityProfiles()
                ->with(['utilityTypes.tariffBands'])
                ->orderBy('name')
                ->get();
            $selectedProfileId = old(
                'utility_profile_id',
                $editingInvoice?->utilityProfileIdFromLines() ?? $selectedLease->utility_profile_id,
            );
            $utilityProfile = filled($selectedProfileId)
                ? $utilityProfiles->firstWhere('id', (int) $selectedProfileId)
                : null;
            $utilityTypes = $utilityProfile?->utilityTypes ?? collect();
            $utilityProfilesPayload = $this->utilityProfilesPayload($utilityProfiles);
            $previousInvoices = Invoice::historyForLease($selectedLease);

            if ($editingInvoice) {
                $formLines = $editingInvoice->formLines();
                $seededUtilityLines = $formLines['utility'];
                $seededJournalLines = $formLines['journal'];
                $lastInvoice = Invoice::preceding($editingInvoice);
                $openingBalance = (float) $editingInvoice->opening_balance;
            } else {
                $lastInvoice = Invoice::latestForLease($selectedLease);
                $previousUtilityDefaults = $lastInvoice?->previousUtilityDefaults($utilityTypes) ?? [
                    'lines' => [],
                    'readings' => [],
                ];
                $seededUtilityLines = $previousUtilityDefaults['lines'];
                $previousReadingsBySlug = $previousUtilityDefaults['readings'];
                $seededJournalLines = $selectedLease->invoiceJournalDefaults();
                $openingBalance = (float) ($lastInvoice?->amount ?? 0);
            }

            $depositRequired = $this->depositSum($selectedLease, 'deposit-reqd', $editingInvoice);
            $depositPaid = $this->depositSum($selectedLease, 'deposit-paid', $editingInvoice);
        }

        return view('invoices.create', [
            'leases' => $leases,
            'selectedLease' => $selectedLease,
            'status' => $status,
            'debitTypes' => $debitTypes,
            'creditTypes' => $creditTypes,
            'utilityTypes' => $utilityTypes,
            'utilityProfiles' => $utilityProfiles,
            'utilityProfilesPayload' => $utilityProfilesPayload,
            'utilityProfile' => $utilityProfile,
            'lastInvoice' => $lastInvoice,
            'editingInvoice' => $editingInvoice,
            'seededUtilityLines' => $seededUtilityLines,
            'seededJournalLines' => $seededJournalLines,
            'previousReadingsBySlug' => $previousReadingsBySlug,
            'previousInvoices' => $previousInvoices,
            'depositRequired' => $depositRequired,
            'depositPaid' => $depositPaid,
            'openingBalance' => $openingBalance,
        ]);
    }

    private function depositSum(UnitLease $lease, string $slug, ?Invoice $except = null): float
    {
        return (float) JournalEntry::query()
            ->where('unit_lease_id', $lease->id)
            ->when($except, fn ($query) => $query->where('invoice_id', '!=', $except->id))
            ->whereHas('journalType', fn ($query) => $query->where('slug', $slug))
            ->sum('amount');
    }

    /**
     * @param  Collection<int, UtilityProfile>  $profiles
     * @return list<array{id: int, name: string, types: list<array{id: int, name: string, slug: string}>, tariffs: list<array<string, mixed>>}>
     */
    private function utilityProfilesPayload(Collection $profiles): array
    {
        return $profiles
            ->map(function (UtilityProfile $profile): array {
                $types = $profile->utilityTypes;

                return [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'types' => $types
                        ->map(fn (JournalType $type): array => [
                            'id' => $type->id,
                            'name' => $type->name,
                            'slug' => $type->slug,
                        ])
                        ->values()
                        ->all(),
                    'tariffs' => $types
                        ->map->tariffPayload()
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }
}
