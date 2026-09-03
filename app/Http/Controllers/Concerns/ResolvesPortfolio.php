<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Property;
use App\Models\PropertyManager;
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
        if ($this->canBypassRentalScope($request)) {
            return Property::query();
        }

        return $this->rentalScope($request)->properties();
    }

    /**
     * @return Builder<UnitLease>
     */
    protected function visibleUnitLeases(Request $request): Builder
    {
        if ($this->canBypassRentalScope($request)) {
            return UnitLease::query();
        }

        return $this->rentalScope($request)->unitLeases();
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
}
