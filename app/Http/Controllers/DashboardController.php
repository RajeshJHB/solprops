<?php

namespace App\Http\Controllers;

use App\Services\PropertyManagerProvisioner;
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

        return view('dashboard', [
            'user' => $user,
        ]);
    }
}
