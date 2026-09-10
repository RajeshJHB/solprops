<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\ManagerStoreRequest;
use App\Http\Requests\ManagerUpdateRequest;
use App\Models\Manager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class ManagerController extends Controller implements HasMiddleware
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
        $workspace = $this->rentalScope($request)->workspace();

        return view('managers.index', [
            'managers' => $workspace
                ? $workspace->managers()->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(ManagerStoreRequest $request): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();

        $workspace->managers()->create($request->validated());

        return redirect()->route('managers.index')->with('success', 'Manager added.');
    }

    public function update(ManagerUpdateRequest $request, Manager $manager): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $manager->property_manager_id);

        $manager->update($request->validated());

        return redirect()->route('managers.index')->with('success', 'Manager updated.');
    }

    public function destroy(Request $request, Manager $manager): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $manager->property_manager_id);

        if ($manager->isAssigned()) {
            return redirect()
                ->route('managers.index')
                ->with('error', 'This manager is assigned to lease IDs and cannot be deleted.');
        }

        $manager->delete();

        return redirect()->route('managers.index')->with('success', 'Manager deleted.');
    }
}
