<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\JournalTypeStoreRequest;
use App\Http\Requests\JournalTypeUpdateRequest;
use App\Models\JournalType;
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

    public function utilities(Request $request): View
    {
        return $this->listing($request, JournalKind::Utility);
    }

    public function store(JournalTypeStoreRequest $request): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        DefaultJournalTypes::ensureFor($workspace);

        $name = trim($request->validated('name'));
        $kind = JournalKind::from($request->validated('kind'));

        $workspace->journalTypes()->create([
            'kind' => $kind,
            'name' => $name,
            'slug' => $this->uniqueSlug($workspace->id, $kind, $name),
            'sort_order' => $workspace->journalTypes()->where('kind', $kind)->max('sort_order') + 1,
            'is_default' => false,
        ]);

        return redirect()->route($kind->indexRouteName())->with('success', 'Type added.');
    }

    public function update(JournalTypeUpdateRequest $request, JournalType $journalType): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $journalType->property_manager_id);

        $journalType->update([
            'name' => trim($request->validated('name')),
        ]);

        return redirect()->route($journalType->kind->indexRouteName())->with('success', 'Type updated.');
    }

    public function destroy(Request $request, JournalType $journalType): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $journalType->property_manager_id);

        abort_if($journalType->journalEntries()->exists(), 422, 'This type is used on invoices and cannot be deleted.');

        $kind = $journalType->kind;
        $journalType->delete();

        return redirect()->route($kind->indexRouteName())->with('success', 'Type deleted.');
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
        ]);
    }

    private function uniqueSlug(int $workspaceId, JournalKind $kind, string $name): string
    {
        $base = Str::slug($name) ?: 'type';
        $slug = $base;
        $suffix = 2;

        while (
            JournalType::query()
                ->where('property_manager_id', $workspaceId)
                ->where('kind', $kind)
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
