<?php

namespace App\Http\Controllers;

use App\Services\PropertyManagerProvisioner;
use App\Support\ActiveRentalScope;
use Illuminate\Http\Request;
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

        $scope = ActiveRentalScope::forUser($user);
        $buildingCount = 0;
        $rentalIdCount = 0;

        if (! $scope->isEmpty()) {
            $buildingCount = $scope->propertyIds()->count();
            $rentalIdCount = $scope->unitLeaseIds()->count();
        }

        return view('dashboard', [
            'user' => $user,
            'buildingCount' => $buildingCount,
            'rentalIdCount' => $rentalIdCount,
        ]);
    }
}
