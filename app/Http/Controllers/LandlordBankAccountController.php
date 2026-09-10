<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\LandlordBankAccountStoreRequest;
use App\Http\Requests\LandlordBankAccountUpdateRequest;
use App\Models\Landlord;
use App\Models\LandlordBankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class LandlordBankAccountController extends Controller implements HasMiddleware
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

    public function store(LandlordBankAccountStoreRequest $request, Landlord $landlord): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);

        $landlord->bankAccounts()->create($request->validated());

        return redirect()->route('landlords.show', $landlord)->with('success', 'Bank account added.');
    }

    public function edit(Request $request, Landlord $landlord, LandlordBankAccount $bankAccount): View
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);
        abort_unless($bankAccount->landlord_id === $landlord->id, 404);

        $landlord->load(['bankAccounts.bank']);

        return view('landlords.show', [
            'landlord' => $landlord,
            'banks' => $workspace->banks()->orderBy('name')->get(),
            'editingAccount' => $bankAccount,
        ]);
    }

    public function update(
        LandlordBankAccountUpdateRequest $request,
        Landlord $landlord,
        LandlordBankAccount $bankAccount,
    ): RedirectResponse {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);
        abort_unless($bankAccount->landlord_id === $landlord->id, 404);

        $bankAccount->update($request->validated());

        return redirect()->route('landlords.show', $landlord)->with('success', 'Bank account updated.');
    }

    public function destroy(Request $request, Landlord $landlord, LandlordBankAccount $bankAccount): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $landlord->property_manager_id);
        abort_unless($bankAccount->landlord_id === $landlord->id, 404);

        $bankAccount->delete();

        return redirect()->route('landlords.show', $landlord)->with('success', 'Bank account removed.');
    }
}
