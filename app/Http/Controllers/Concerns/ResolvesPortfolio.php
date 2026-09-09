<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Property;
use App\Models\PropertyManager;
use App\Models\Unit;
use App\Models\UnitLease;
use App\Support\ActiveRentalScope;
use App\Support\CurrentPortfolio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait ResolvesPortfolio
{
    protected function rentalScope(Request $request): ActiveRentalScope
    {
        return ActiveRentalScope::forUser($request->user());
    }

    protected function canBypassRentalScope(Request $request): bool
    {
        return $request->user()?->isRoleManager() ?? false;
    }

    /**
     * Workspace used for licence/stamping creates: the active rental portfolio's
     * property manager. Falls back to the user's linked workspace only when needed
     * for provisioning paths that still reference CurrentPortfolio.
     */
    protected function portfolio(Request $request): PropertyManager
    {
        $workspace = $this->rentalScope($request)->workspace();

        if ($workspace) {
            return $workspace;
        }

        return app(CurrentPortfolio::class)->forUser($request->user());
    }

    protected function ensurePortfolioOwns(PropertyManager $portfolio, int $propertyManagerId): void
    {
        abort_unless($portfolio->id === $propertyManagerId, 404);
    }

    /**
     * Role Managers may browse every workspace only when no rental portfolio is
     * selected. A selected portfolio scopes lists the same way as a Property Manager.
     */
    protected function listsAllWorkspaces(Request $request): bool
    {
        return $this->canBypassRentalScope($request) && $this->rentalScope($request)->isEmpty();
    }

    protected function ensureRentalAccess(Request $request, string $type, int $id): void
    {
        if ($this->canBypassRentalScope($request) && in_array($type, ['property', 'unit', 'unit_lease'], true)) {
            return;
        }

        $scope = $this->rentalScope($request);

        $allowed = match ($type) {
            'property' => $scope->canAccessProperty($id),
            'unit' => $scope->canAccessUnit($id),
            'unit_lease' => $scope->canAccessUnitLease($id),
            'landlord' => $scope->canAccessLandlord($id),
            'tenant' => $scope->canAccessTenant($id),
            'bank' => $scope->canAccessBank($id),
            default => false,
        };

        abort_unless($allowed, 404);
    }

    protected function requireActiveRentalScope(Request $request): ActiveRentalScope
    {
        $scope = $this->rentalScope($request);

        abort_unless(! $scope->isEmpty(), 403, 'Select an active rental portfolio first.');

        return $scope;
    }

    /**
     * @return Builder<Property>
     */
    protected function visibleProperties(Request $request): Builder
    {
        if ($this->listsAllWorkspaces($request)) {
            return Property::query();
        }

        return $this->rentalScope($request)->properties();
    }

    /**
     * @return Builder<UnitLease>
     */
    protected function visibleUnitLeases(Request $request): Builder
    {
        if ($this->listsAllWorkspaces($request)) {
            return UnitLease::query();
        }

        return $this->rentalScope($request)->unitLeases();
    }

    /**
     * Buildings that belong to the active portfolio (via its lease IDs) or were
     * created while that portfolio was selected.
     *
     * @return Builder<Property>
     */
    protected function workspaceBuildings(Request $request): Builder
    {
        if ($this->listsAllWorkspaces($request)) {
            return Property::query();
        }

        $scope = $this->rentalScope($request);
        $workspace = $scope->workspace()
            ?? $request->user()?->propertyManager;

        abort_unless($workspace, 403, 'Select an active rental portfolio first.');

        $query = Property::query()->where('property_manager_id', $workspace->id);

        if ($scope->isEmpty() || $scope->portfolio === null) {
            return $query;
        }

        $portfolioPropertyIds = $scope->propertyIds();
        $portfolioId = $scope->portfolio->id;

        return $query->where(function (Builder $buildings) use ($portfolioPropertyIds, $portfolioId): void {
            $buildings
                ->whereIn('id', $portfolioPropertyIds->isEmpty() ? [0] : $portfolioPropertyIds->all())
                ->orWhere('rental_portfolio_id', $portfolioId);
        });
    }

    /**
     * @return Builder<Unit>
     */
    protected function visibleUnits(Request $request): Builder
    {
        if ($this->listsAllWorkspaces($request)) {
            return Unit::query();
        }

        return $this->rentalScope($request)->units();
    }

    protected function workspaceForProperty(Request $request, Property $property): PropertyManager
    {
        if ($this->canBypassRentalScope($request)) {
            return $property->propertyManager()
                ->firstOrFail();
        }

        $workspace = $this->requireActiveRentalScope($request)->workspace();

        abort_unless(
            $workspace !== null && (int) $workspace->id === (int) $property->property_manager_id,
            404
        );

        return $workspace;
    }

    protected function workspaceForUnit(Request $request, Unit $unit): PropertyManager
    {
        if ($unit->property) {
            return $this->workspaceForProperty($request, $unit->property);
        }

        if ($this->canBypassRentalScope($request)) {
            return $unit->propertyManager()
                ->firstOrFail();
        }

        $workspace = $this->requireActiveRentalScope($request)->workspace();

        abort_unless(
            $workspace !== null && (int) $workspace->id === (int) $unit->property_manager_id,
            404
        );

        return $workspace;
    }
}
