<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\UtilityProfileStoreRequest;
use App\Http\Requests\UtilityProfileUpdateRequest;
use App\Models\UtilityProfile;
use App\Support\DefaultJournalTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class UtilityProfileController extends Controller implements HasMiddleware
{
    use ResolvesPortfolio;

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
        $this->ensureCanConfigure($request);
        $workspace = $this->rentalScope($request)->workspace();

        $profiles = $workspace
            ? $workspace->utilityProfiles()->withCount(['utilityTypes', 'unitLeases'])->get()
            : collect();

        return view('utility-profiles.index', [
            'profiles' => $profiles,
        ]);
    }

    public function show(Request $request, UtilityProfile $utilityProfile): View
    {
        $this->ensureOwns($request, $utilityProfile);
        DefaultJournalTypes::ensureUtilitiesFor($utilityProfile);

        $types = $utilityProfile->utilityTypes()->get();

        return view('journal-types.index', [
            'kind' => JournalKind::Utility,
            'types' => $types,
            'profile' => $utilityProfile,
        ]);
    }

    public function store(UtilityProfileStoreRequest $request): RedirectResponse
    {
        $this->ensureCanConfigure($request);
        $workspace = $this->requireActiveRentalScope($request)->workspace();

        $profile = $workspace->utilityProfiles()->create([
            'name' => trim($request->validated('name')),
        ]);

        DefaultJournalTypes::ensureUtilitiesFor($profile);

        return redirect()
            ->route('utility-profiles.show', $profile)
            ->with('success', 'Profile created.');
    }

    public function update(UtilityProfileUpdateRequest $request, UtilityProfile $utilityProfile): RedirectResponse
    {
        $this->ensureOwns($request, $utilityProfile);

        $utilityProfile->update([
            'name' => trim($request->validated('name')),
        ]);

        return redirect()
            ->route('utility-profiles.index')
            ->with('success', 'Profile renamed.');
    }

    public function destroy(Request $request, UtilityProfile $utilityProfile): RedirectResponse
    {
        $this->ensureOwns($request, $utilityProfile);

        abort_unless($utilityProfile->canBeDeleted(), 422, 'This profile is assigned to lease IDs or used on invoices and cannot be deleted.');

        $utilityProfile->delete();

        return redirect()
            ->route('utility-profiles.index')
            ->with('success', 'Profile deleted.');
    }

    private function ensureOwns(Request $request, UtilityProfile $profile): void
    {
        $this->ensureCanConfigure($request);
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $profile->property_manager_id);
    }

    private function ensureCanConfigure(Request $request): void
    {
        abort_unless($request->user()?->canConfigureUtilityTypes() ?? false, 403);
    }
}
