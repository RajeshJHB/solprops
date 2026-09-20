<?php

namespace App\Http\Controllers;

use App\Enums\AppRole;
use App\Http\Middleware\EnsureRoleManager;
use App\Http\Requests\LicenceUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class LicenceController extends Controller implements HasMiddleware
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
        $users = User::query()
            ->whereHas('roles', fn ($query) => $query->where('number', AppRole::PropertyManager->value))
            ->orderBy('name')
            ->get();

        return view('licences.index', [
            'users' => $users,
        ]);
    }

    public function update(LicenceUpdateRequest $request, User $user): RedirectResponse
    {
        $maxActiveLeaseIds = $request->boolean('unlimited')
            ? null
            : (int) $request->validated('max_active_lease_ids');

        $user->applyActiveLeaseLimit($maxActiveLeaseIds);

        return redirect()
            ->route('licences.index')
            ->with('success', 'Licence updated for '.$user->name.'.');
    }
}
