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
        $portfolio = $this->portfolio($request);

        return view('landlords.index', [
            'landlords' => $portfolio->landlords()->withCount('bankAccounts')->orderBy('surname')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('landlords.create', [
            'banks' => $this->portfolio($request)->banks()->orderBy('name')->get(),
        ]);
    }

    public function store(LandlordStoreRequest $request): RedirectResponse
    {
        $portfolio = $this->portfolio($request);
        $data = $request->safe()->except(['account_name', 'account_number', 'account_type', 'other_details', 'bank_id']);

        $landlord = $portfolio->landlords()->create($data);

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
        $this->ensurePortfolioOwns($this->portfolio($request), $landlord->property_manager_id);

        $landlord->load(['bankAccounts.bank']);

        return view('landlords.show', [
            'landlord' => $landlord,
            'banks' => $this->portfolio($request)->banks()->orderBy('name')->get(),
        ]);
    }

    public function edit(Request $request, Landlord $landlord): View
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $landlord->property_manager_id);

        return view('landlords.edit', compact('landlord'));
    }

    public function update(LandlordUpdateRequest $request, Landlord $landlord): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $landlord->property_manager_id);

        $landlord->update($request->validated());

        return redirect()->route('landlords.show', $landlord)->with('success', 'Landlord updated.');
    }

    public function destroy(Request $request, Landlord $landlord): RedirectResponse
    {
        $this->ensurePortfolioOwns($this->portfolio($request), $landlord->property_manager_id);

        $landlord->delete();

        return redirect()->route('landlords.index')->with('success', 'Landlord deleted.');
    }
}
