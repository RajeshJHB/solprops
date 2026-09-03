<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\LandlordStoreRequest;
use App\Http\Requests\LandlordUpdateRequest;
use App\Models\Landlord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class LandlordController extends Controller implements HasMiddleware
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

        return view('landlords.index', [
            'landlords' => $workspace
                ? $workspace->landlords()->withCount('bankAccounts')->orderBy('surname')->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();

        return view('landlords.create', [
            'banks' => $workspace->banks()->orderBy('name')->get(),
        ]);
    }

    public function store(LandlordStoreRequest $request): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $data = $request->safe()->except(['account_name', 'account_number', 'account_type', 'other_details', 'bank_id']);

        $landlord = $workspace->landlords()->create($data);

        if ($request->filled('account_name') && $request->filled('account_number')) {
            $landlord->bankAccounts()->create([
                'bank_id' => $request->validated('bank_id'),
                'account_name' => $request->validated('account_name'),
                'account_number' => $request->validated('account_number'),
                'account_type' => $request->validated('account_type'),
                'other_details' => $request->validated('other_details'),
            ]);
        }

        return redirect()->route('landlords.show', $landlord)->with('success', 'Landlord created.');
    }

    public function show(Request $request, Landlord $landlord): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $landlord->load(['bankAccounts.bank']);

        return view('landlords.show', [
            'landlord' => $landlord,
            'banks' => $workspace->banks()->orderBy('name')->get(),
        ]);
    }

    public function edit(Request $request, Landlord $landlord): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        return view('landlords.edit', compact('landlord'));
    }

    public function update(LandlordUpdateRequest $request, Landlord $landlord): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $landlord->update($request->validated());

        return redirect()->route('landlords.show', $landlord)->with('success', 'Landlord updated.');
    }

    public function destroy(Request $request, Landlord $landlord): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $landlord->delete();

        return redirect()->route('landlords.index')->with('success', 'Landlord deleted.');
    }
}
