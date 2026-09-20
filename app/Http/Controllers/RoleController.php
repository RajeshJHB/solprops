<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureRoleManager;
use App\Http\Requests\RoleStoreRequest;
use App\Http\Requests\RoleUpdateRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class RoleController extends Controller implements HasMiddleware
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
        Role::ensureSystemRoles();

        $roles = Role::query()->orderBy('number')->get();

        return view('roles.index', compact('roles'));
    }

    public function store(RoleStoreRequest $request): RedirectResponse
    {
        Role::ensureSystemRoles();

        Role::query()->create([
            'number' => Role::nextCustomNumber(),
            'name' => $request->validated('name'),
        ]);

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse
    {
        $role->update([
            'name' => $request->validated('name'),
        ]);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isProtected()) {
            return redirect()->route('roles.index')->with('error', 'System roles cannot be deleted.');
        }

        $lastRole = Role::query()->orderBy('number', 'desc')->first();

        if ($lastRole && $lastRole->id === $role->id) {
            $role->users()->detach();
            $role->delete();

            return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
        }

        return redirect()->route('roles.index')->with('error', 'You can only delete the last role.');
    }
}
