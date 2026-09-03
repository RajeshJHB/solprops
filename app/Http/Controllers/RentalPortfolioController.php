<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\RentalPortfolioStoreRequest;
use App\Http\Requests\RentalPortfolioUpdateRequest;
use App\Models\RentalPortfolio;
use App\Models\UnitLease;
use App\Models\User;
use App\Support\PropertyPlaceholderRental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            EnsurePropertyManager::class,
        ];
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $isRoleManager = $actor->isRoleManager();

        if ($isRoleManager) {
            $this->ensurePlaceholderRentalsExist();
        }

        $selectedUserId = $isRoleManager
            ? old('user_id', $request->query('user_id'))
            : $actor->id;

        return view('rental-portfolios.index', [
            ...$this->selectionData($actor),
            'userPortfolioMap' => $this->userPortfolioMap($actor),
            'storeUrl' => route('rental-portfolios.store'),
            'selectedUserId' => $selectedUserId,
            'selectedPortfolioId' => old('portfolio_id', $request->query('portfolio_id')),
            'createModePreferred' => $request->boolean('create'),
            'canSelectUser' => $isRoleManager,
            'isRoleManager' => $isRoleManager,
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
        $userId = (int) $request->validated('user_id');

        $portfolio = RentalPortfolio::query()->create([
            'property_manager_id' => $firstLease->property_manager_id,
            'name' => $request->validated('name'),
            'created_by' => $request->user()->id,
        ]);

        $portfolio->unitLeases()->sync($leaseIds);
        $this->assignSingleUser($portfolio, $userId, $request->user());

        return redirect()
            ->route('rental-portfolios.index', [
                'user_id' => $userId,
                'portfolio_id' => $portfolio->id,
            ])
            ->with('success', 'Rental portfolio created and allocated.');
    }

    public function show(Request $request, RentalPortfolio $rentalPortfolio): View
    {
        $this->ensureCanViewPortfolio($request->user(), $rentalPortfolio);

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

    public function edit(RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        return redirect()->route('rental-portfolios.index');
    }

    public function update(RentalPortfolioUpdateRequest $request, RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $userId = (int) $request->validated('user_id');

        $rentalPortfolio->update([
            'name' => $request->validated('name'),
        ]);

        $rentalPortfolio->unitLeases()->sync($request->validated('unit_lease_ids'));
        $this->assignSingleUser($rentalPortfolio, $userId, $request->user());

        return redirect()
            ->route('rental-portfolios.index', [
                'user_id' => $userId,
                'portfolio_id' => $rentalPortfolio->id,
            ])
            ->with('success', 'Rental portfolio updated.');
    }

    public function destroy(Request $request, RentalPortfolio $rentalPortfolio): RedirectResponse
    {
        $this->ensureCanManagePortfolio($request->user(), $rentalPortfolio);

        $userId = $rentalPortfolio->users()->value('users.id');

        User::query()
            ->where('active_rental_portfolio_id', $rentalPortfolio->id)
            ->update(['active_rental_portfolio_id' => null]);

        $rentalPortfolio->delete();

        return redirect()
            ->route('rental-portfolios.index', array_filter([
                'user_id' => $request->user()->isRoleManager() ? $userId : null,
            ]))
            ->with('success', 'Rental portfolio deleted.');
    }

    /**
     * @return array{leases: Collection<int, UnitLease>, users: Collection<int, User>}
     */
    private function selectionData(User $actor): array
    {
        if ($actor->isRoleManager()) {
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

        $leaseIds = $this->allocatedLeaseIdsFor($actor);

        return [
            'leases' => UnitLease::query()
                ->with(['property', 'unit', 'tenant', 'propertyManager'])
                ->whereIn('id', $leaseIds->isEmpty() ? [0] : $leaseIds->all())
                ->orderBy('property_manager_id')
                ->orderByRaw('CAST(rental_id AS UNSIGNED)')
                ->orderBy('id')
                ->get(),
            'users' => collect([$actor]),
        ];
    }

    /**
     * @return array<string, array{portfolios: list<array{id: int, name: string, unit_lease_ids: list<int>, update_url: string, destroy_url: string}>}>
     */
    private function userPortfolioMap(User $actor): array
    {
        $users = $actor->isRoleManager()
            ? User::query()->with(['rentalPortfolios.unitLeases'])->orderBy('name')->get()
            : collect([$actor->loadMissing(['rentalPortfolios.unitLeases'])]);

        $map = [];

        foreach ($users as $user) {
            $map[(string) $user->id] = [
                'portfolios' => $user->rentalPortfolios
                    ->sortBy('name')
                    ->values()
                    ->map(fn (RentalPortfolio $portfolio): array => [
                        'id' => $portfolio->id,
                        'name' => $portfolio->name,
                        'unit_lease_ids' => $portfolio->unitLeases
                            ->pluck('id')
                            ->map(fn ($id) => (int) $id)
                            ->values()
                            ->all(),
                        'update_url' => route('rental-portfolios.update', $portfolio),
                        'destroy_url' => route('rental-portfolios.destroy', $portfolio),
                    ])
                    ->all(),
            ];
        }

        return $map;
    }

    /**
     * @return Collection<int, int>
     */
    private function allocatedLeaseIdsFor(User $user): Collection
    {
        return $user->rentalPortfolios()
            ->with('unitLeases:id')
            ->get()
            ->flatMap(fn (RentalPortfolio $portfolio) => $portfolio->unitLeases->pluck('id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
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

    private function ensureCanViewPortfolio(User $actor, RentalPortfolio $portfolio): void
    {
        if ($actor->isRoleManager()) {
            return;
        }

        abort_unless(
            $portfolio->users()->where('users.id', $actor->id)->exists(),
            403
        );
    }

    private function ensureCanManagePortfolio(User $actor, RentalPortfolio $portfolio): void
    {
        $this->ensureCanViewPortfolio($actor, $portfolio);
    }

    /**
     * Backfill inactive rental IDs for buildings that were created without one,
     * and fold duplicate single-unit placeholder shells into the real unit.
     */
    private function ensurePlaceholderRentalsExist(): void
    {
        app(PropertyPlaceholderRental::class)->backfillMissingRentals();
    }
}
