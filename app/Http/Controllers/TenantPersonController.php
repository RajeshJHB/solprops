<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortfolio;
use App\Http\Middleware\EnsurePropertyManager;
use App\Http\Requests\TenantPersonStoreRequest;
use App\Http\Requests\TenantPersonUpdateRequest;
use App\Models\Tenant;
use App\Models\TenantPerson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

class TenantPersonController extends Controller implements HasMiddleware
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

    public function store(TenantPersonStoreRequest $request, Tenant $tenant): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);

        $data = $request->validated();
        $data['sort_order'] = ((int) $tenant->people()->where('kind', $data['kind'])->max('sort_order')) + 1;

        $tenant->people()->create($data);

        return redirect()
            ->route('tenants.edit', $tenant)
            ->with('success', ucfirst($data['kind']).' added.');
    }

    public function update(
        TenantPersonUpdateRequest $request,
        Tenant $tenant,
        TenantPerson $person,
    ): RedirectResponse {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);
        abort_unless($person->tenant_id === $tenant->id, 404);

        $person->update($request->validated());

        return redirect()
            ->route('tenants.edit', $tenant)
            ->with('success', $person->kind->label().' updated.');
    }

    public function destroy(Request $request, Tenant $tenant, TenantPerson $person): RedirectResponse
    {
        $workspace = $this->requireActiveRentalScope($request)->workspace();
        $this->ensurePortfolioOwns($workspace, $tenant->property_manager_id);
        abort_unless($person->tenant_id === $tenant->id, 404);

        $kind = $person->kind->label();
        $person->delete();

        return redirect()
            ->route('tenants.edit', $tenant)
            ->with('success', $kind.' removed.');
    }
}
