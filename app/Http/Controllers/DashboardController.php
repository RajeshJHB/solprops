<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\PropertyManagerProvisioner;
use App\Support\ActiveRentalScope;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PropertyManagerProvisioner $provisioner): View
    {
        $user = $request->user();

        if (
            (! $user->isLandlord() && ! $user->isTenant())
            || $user->isRoleManager()
            || $user->isPropertyManager()
        ) {
            if (! $user->active_property_manager_id) {
                $user->refresh();
            }

            if (! $user->propertyManager || ! $user->isPropertyManager()) {
                $provisioner->provisionForNewUser($user);
                $user->unsetRelation('roles');
                $user->unsetRelation('propertyManager');
            }
        }

        $user->load([
            'roles',
            'propertyManager',
            'rentalPortfolios' => fn ($query) => $query->orderBy('name'),
            'activeRentalPortfolio',
        ]);

        return view('dashboard', [
            'user' => $user,
            'units' => $this->portfolioUnits(ActiveRentalScope::forUser($user)),
        ]);
    }

    /**
     * @return Collection<int, Unit>
     */
    private function portfolioUnits(ActiveRentalScope $scope): Collection
    {
        if ($scope->isEmpty()) {
            return collect();
        }

        return $scope->units()
            ->with('property')
            ->get()
            ->sortBy(fn (Unit $unit): string => mb_strtolower(
                $unit->buildingName().'|'.$unit->buildingNickName().'|'.$unit->displayName()
            ))
            ->values();
    }
}
