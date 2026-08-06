<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureRoleManager;
use App\Http\Requests\RentalPortfolioStoreRequest;
use App\Http\Requests\RentalPortfolioUpdateRequest;
use App\Models\RentalPortfolio;
use App\Models\UnitLease;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RentalPortfolioController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            'auth',
            'verified',
            EnsureRoleManager::class,
        ];
    }

    public function index(): View
    {
        return view('rental-portfolios.index', [
            ...$this->selectionData(),
            'portfolios' => RentalPortfolio::query()
                ->with(['users'])
                ->withCount(['unitLeases', 'users'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('rental-portfolios.index');
    }

    public function store(RentalPortfolioStoreRequest $request): RedirectResponse
    {
        $leaseIds = $request->validated('unit_lease_ids');
        $firstLease = UnitLease::query()->findOrFail($leaseIds[0]);

        $portfolio = RentalPortfolio::query()->create([
            'property_manager_id' => $firstLease->property_manager_id,
            'name' => $request->validated('name'),
            'created_by' => $request->user()->id,
        ]);

        $portfolio->unitLeases()->sync($leaseIds);
        $this->assignSingleUser($portfolio, (int) $request->validated('user_id'), $request->user());

        return redirect()
            ->route('rental-portfolios.show', $portfolio)
            ->with('success', 'Rental portfolio created and allocated.');
    }

    public function show(RentalPortfolio $rentalPortfolio): View
    {
        $rentalPortfolio->load([
            'unitLeases.property',
            'unitLeases.unit',
            'unitLeases.tenant',
            'unitLeases.propertyManager',
            'users',
        ]);

        return view('rental-portfolios.show', [
            'portfolio' => $rentalPortfolio,
        ]);
    }

    public function edit(RentalPortfolio $rentalPortfolio): View
    {
        $rentalPortfolio->load(['unitLeases', 'users']);

        return view('rental-portfolios.edit', [
            'portfolio' => $rentalPortfolio,
            ...$this->selectionData(),
        ]);
    }

    public function update(RentalPortfolioUpdateRequest $request, RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $rentalPortfolio->update([
            'name' => $request->validated('name'),
        ]);

        $rentalPortfolio->unitLeases()->sync($request->validated('unit_lease_ids'));
        $this->assignSingleUser($rentalPortfolio, (int) $request->validated('user_id'), $request->user());

        return redirect()
            ->route('rental-portfolios.show', $rentalPortfolio)
            ->with('success', 'Rental portfolio updated.');
    }

    public function destroy(RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $rentalPortfolio->delete();

        return redirect()
            ->route('rental-portfolios.index')
            ->with('success', 'Rental portfolio deleted.');
    }

    /**
     * @return array{leases: Collection<int, UnitLease>, users: Collection<int, User>}
     */
    private function selectionData(): array
    {
        return [
            'leases' => UnitLease::query()
                ->with(['property', 'unit', 'tenant', 'propertyManager'])
                ->orderBy('property_manager_id')
                ->orderByRaw('CAST(rental_id AS UNSIGNED)')
                ->orderBy('id')
                ->get(),
            'users' => User::query()->orderBy('name')->get(),
        ];
    }

    private function assignSingleUser(RentalPortfolio $portfolio, int $userId, User $assignedBy): void
    {
        $portfolio->users()->sync([
            $userId => [
                'assigned_by' => $assignedBy->id,
                'assigned_at' => Carbon::now(),
            ],
        ]);
    }
}
