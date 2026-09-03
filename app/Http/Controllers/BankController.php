<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\BankStoreRequest;
use App\Http\Requests\BankUpdateRequest;
use App\Models\Bank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class BankController extends Controller implements HasMiddleware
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

        return view('banks.index', [
            'banks' => $workspace
                ? $workspace->banks()->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(BankStoreRequest $request): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();

        $workspace->banks()->create($request->validated());

        return redirect()->route('banks.index')->with('success', 'Bank added.');
    }

    public function update(BankUpdateRequest $request, Bank $bank): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $bank->property_manager_id);

        $bank->update($request->validated());

        return redirect()->route('banks.index')->with('success', 'Bank updated.');
    }

    public function destroy(Request $request, Bank $bank): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $bank->property_manager_id);

        $bank->delete();

        return redirect()->route('banks.index')->with('success', 'Bank deleted.');
    }
}
