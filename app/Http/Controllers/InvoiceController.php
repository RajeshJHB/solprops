<?php

namespace App\Http\Controllers;

use App\Actions\IssueInvoice;
use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\InvoiceStoreRequest;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\UnitLease;
use App\Support\DefaultJournalTypes;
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
        $status = $this->leaseStatusFilter($request);
        $leases = $this->invoiceableLeases($request, $status);
        $selectedLease = $this->selectedLease($request, $leases);

        $debitTypes = collect();
        $creditTypes = collect();
        $utilityTypes = collect();
        $lastInvoice = null;
        $previousInvoices = [];
        $depositRequired = 0.0;
        $depositPaid = 0.0;

        if ($selectedLease) {
            DefaultJournalTypes::ensureFor($selectedLease->propertyManager);
            $types = $selectedLease->propertyManager->journalTypes()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
            $debitTypes = $types->where('kind', JournalKind::Debit)->values();
            $creditTypes = $types->where('kind', JournalKind::Credit)->values();
            $utilityTypes = $types->where('kind', JournalKind::Utility)->values();
            $lastInvoice = Invoice::latestForLease($selectedLease);
            $previousInvoices = Invoice::historyForLease($selectedLease);
            $depositRequired = $this->depositSum($selectedLease, 'deposit-reqd');
            $depositPaid = $this->depositSum($selectedLease, 'deposit-paid');
        }

        return view('invoices.create', [
            'leases' => $leases,
            'selectedLease' => $selectedLease,
            'status' => $status,
            'debitTypes' => $debitTypes,
            'creditTypes' => $creditTypes,
            'utilityTypes' => $utilityTypes,
            'lastInvoice' => $lastInvoice,
            'previousInvoices' => $previousInvoices,
            'depositRequired' => $depositRequired,
            'depositPaid' => $depositPaid,
        ]);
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
            ->with(['property', 'unit', 'landlord', 'tenant'])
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

    private function depositSum(UnitLease $lease, string $slug): float
    {
        return (float) JournalEntry::query()
            ->where('unit_lease_id', $lease->id)
            ->whereHas('journalType', fn ($query) => $query->where('slug', $slug))
            ->sum('amount');
    }
}
