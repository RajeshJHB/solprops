<?php

namespace App\Http\Controllers;

use App\Actions\BuildAccountStatement;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\StatementShowRequest;
use App\Models\UnitLease;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StatementController extends Controller implements HasMiddleware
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
        $leases = $this->statementLeases($request, $status);
        $selectedLease = $this->selectedLease($request, $leases);

        return view('statements.create', [
            'leases' => $leases,
            'selectedLease' => $selectedLease,
            'status' => $status,
            'startDate' => $this->defaultStartDate($request, $selectedLease),
            'endDate' => $request->input('end_date') ?: now()->toDateString(),
        ]);
    }

    public function show(StatementShowRequest $request, BuildAccountStatement $buildStatement): View
    {
        $lease = $this->visibleUnitLeases($request)
            ->with(['tenant.people', 'landlord', 'landlordBankAccount.bank', 'property', 'unit', 'manager'])
            ->findOrFail($request->validated('unit_lease_id'));

        $this->ensureRentalAccess($request, 'unit_lease', $lease->id);

        return view('statements.show', [
            'statement' => $buildStatement(
                $lease,
                $request->validated('start_date'),
                $request->validated('end_date'),
            ),
            'status' => $this->leaseStatusFilter($request),
        ]);
    }

    /**
     * @return Collection<int, UnitLease>
     */
    private function statementLeases(Request $request, string $status): Collection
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
        $selectedId = $request->integer('unit_lease_id');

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

    private function defaultStartDate(Request $request, ?UnitLease $lease): string
    {
        if (filled($request->input('start_date'))) {
            return (string) $request->input('start_date');
        }

        return $lease?->lease_start_date?->toDateString()
            ?: now()->startOfYear()->toDateString();
    }
}
