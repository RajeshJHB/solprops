<?php

namespace App\Http\Controllers;

use App\Actions\UpdateUtilityTariff;
use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\JournalTypeStoreRequest;
use App\Http\Requests\JournalTypeUpdateRequest;
use App\Http\Requests\UtilityTariffUpdateRequest;
use App\Models\JournalType;
use App\Models\UtilityProfile;
use App\Models\UtilityTariffBand;
use App\Support\DefaultJournalTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JournalTypeController extends Controller implements HasMiddleware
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

    public function debits(Request $request): View
    {
        return $this->listing($request, JournalKind::Debit);
    }

    public function credits(Request $request): View
    {
        return $this->listing($request, JournalKind::Credit);
    }

    public function utilities(): RedirectResponse
    {
        return redirect()->route('utility-profiles.index');
    }

    public function store(JournalTypeStoreRequest $request): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        DefaultJournalTypes::ensureFor($workspace);

        $name = trim($request->validated('name'));
        $kind = JournalKind::from($request->validated('kind'));
        $profile = $this->utilityProfileFromRequest($request, $kind);

        if ($kind === JournalKind::Utility) {
            $this->ensureCanConfigureUtilityTypes($request);
        }

        $workspace->journalTypes()->create([
            'kind' => $kind,
            'utility_profile_id' => $profile?->id,
            'name' => $name,
            'slug' => $this->uniqueSlug($workspace->id, $kind, $name, $profile?->id),
            'sort_order' => $workspace->journalTypes()
                ->where('kind', $kind)
                ->when($profile, fn ($query) => $query->where('utility_profile_id', $profile->id))
                ->max('sort_order') + 1,
            'is_default' => false,
        ]);

        return redirect()->to($this->typeIndexUrl($kind, $profile))->with('success', 'Type added.');
    }

    public function update(JournalTypeUpdateRequest $request, JournalType $journalType): RedirectResponse
    {
        if ($journalType->kind === JournalKind::Utility) {
            $this->ensureCanConfigureUtilityTypes($request);
        }

        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $journalType->property_manager_id);

        $journalType->update([
            'name' => trim($request->validated('name')),
        ]);

        return redirect()
            ->to($this->typeIndexUrl($journalType->kind, $journalType->utilityProfile))
            ->with('success', 'Type updated.');
    }

    public function destroy(Request $request, JournalType $journalType): RedirectResponse
    {
        if ($journalType->kind === JournalKind::Utility) {
            $this->ensureCanConfigureUtilityTypes($request);
        }

        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $journalType->property_manager_id);

        abort_if($journalType->journalEntries()->exists(), 422, 'This type is used on invoices and cannot be deleted.');

        $kind = $journalType->kind;
        $profile = $journalType->utilityProfile;
        $journalType->delete();

        return redirect()->to($this->typeIndexUrl($kind, $profile))->with('success', 'Type deleted.');
    }

    public function configure(Request $request, JournalType $journalType): View
    {
        $this->ensureUtilityType($request, $journalType);

        $journalType->load('tariffBands');

        $bands = old('bands', $journalType->tariffBands
            ->map(fn (UtilityTariffBand $band): array => [
                'units' => $band->units,
                'cost_per_unit' => $band->cost_per_unit,
                'factor' => $band->factor,
            ])
            ->all());

        if ($bands === []) {
            $bands = [[
                'units' => '',
                'cost_per_unit' => '',
                'factor' => '1',
            ]];
        }

        return view('journal-types.configure', [
            'type' => $journalType,
            'bands' => $bands,
            'profile' => $journalType->utilityProfile,
        ]);
    }

    public function updateTariff(
        UtilityTariffUpdateRequest $request,
        JournalType $journalType,
        UpdateUtilityTariff $update,
    ): RedirectResponse {
        $this->ensureUtilityType($request, $journalType);
        $update($journalType, $request->validated());

        return redirect()
            ->to($this->typeIndexUrl(JournalKind::Utility, $journalType->utilityProfile))
            ->with('success', 'Calculation saved.');
    }

    private function ensureUtilityType(Request $request, JournalType $journalType): void
    {
        $this->ensureCanConfigureUtilityTypes($request);
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $journalType->property_manager_id);
        abort_unless($journalType->kind === JournalKind::Utility, 404);
        abort_unless($journalType->utility_profile_id !== null, 404);
    }

    private function ensureCanConfigureUtilityTypes(Request $request): void
    {
        abort_unless($request->user()?->canConfigureUtilityTypes() ?? false, 403);
    }

    private function listing(Request $request, JournalKind $kind): View
    {
        $workspace = $this->rentalScope($request)->workspace();

        if ($workspace) {
            DefaultJournalTypes::ensureFor($workspace);
        }

        $types = $workspace
            ? $workspace->journalTypes()
                ->where('kind', $kind)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
            : collect();

        return view('journal-types.index', [
            'kind' => $kind,
            'types' => $types,
            'profile' => null,
        ]);
    }

    private function uniqueSlug(int $workspaceId, JournalKind $kind, string $name, ?int $profileId = null): string
    {
        $base = Str::slug($name) ?: 'type';
        $slug = $base;
        $suffix = 2;

        while (
            JournalType::query()
                ->where('property_manager_id', $workspaceId)
                ->where('kind', $kind)
                ->where('slug', $slug)
                ->when(
                    $kind === JournalKind::Utility,
                    fn ($query) => $query->where('utility_profile_id', $profileId),
                    fn ($query) => $query->whereNull('utility_profile_id'),
                )
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function utilityProfileFromRequest(Request $request, JournalKind $kind): ?UtilityProfile
    {
        if ($kind !== JournalKind::Utility) {
            return null;
        }

        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $profile = UtilityProfile::query()->findOrFail((int) $request->validated('utility_profile_id'));
        $this->ensurePortfolioOwns($workspace, $profile->property_manager_id);

        return $profile;
    }

    private function typeIndexUrl(JournalKind $kind, ?UtilityProfile $profile): string
    {
        if ($kind === JournalKind::Utility && $profile) {
            return route('utility-profiles.show', $profile);
        }

        return route($kind->indexRouteName());
    }
}
