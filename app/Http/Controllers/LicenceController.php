<?php

namespace App\Http\Controllers;

use App\Enums\LicenceTier;
use App\Http\Middleware\EnsureRoleManager;
use App\Http\Requests\LicenceUpdateRequest;
use App\Models\PropertyManager;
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
        $propertyManagers = PropertyManager::query()
            ->with(['activeUsers' => fn ($query) => $query->orderBy('name')])
            ->orderBy('nickname')
            ->get();

        return view('licences.index', [
            'propertyManagers' => $propertyManagers,
            'licenceTiers' => LicenceTier::options(),
        ]);
    }

    public function update(LicenceUpdateRequest $request, PropertyManager $propertyManager): RedirectResponse
    {
        $tier = LicenceTier::from($request->validated('licence_tier'));
        $propertyManager->applyLicence($tier);

        return redirect()
            ->route('licences.index')
            ->with('success', 'Licence updated for '.$propertyManager->nickname.'.');
    }
}
