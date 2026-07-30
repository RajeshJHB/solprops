<?php

namespace App\Http\Middleware;

use App\Services\PropertyManagerProvisioner;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePropertyManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized. Only Property Managers can access this page.');
        }

        if (! $user->active_property_manager_id) {
            $user->refresh();
        }

        // Existing accounts (e.g. Role Managers created before Phase 0) may lack
        // the Property Manager role/portfolio — provision them on first access.
        if ($user->isRoleManager() || $user->isPropertyManager() || (! $user->isLandlord() && ! $user->isTenant())) {
            if (! $user->isPropertyManager() || ! $user->propertyManager) {
                app(PropertyManagerProvisioner::class)->provisionForNewUser($user);
                $user->unsetRelation('roles');
                $user->unsetRelation('propertyManager');
                $user->load(['roles', 'propertyManager']);
            }
        }

        if (! $user->isPropertyManager() || ! $user->propertyManager) {
            abort(403, 'Unauthorized. Only Property Managers can access this page.');
        }

        return $next($request);
    }
}
