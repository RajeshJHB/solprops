@extends('layouts.app')

@section('title', 'Rental portfolios')

@section('content')
@php
    $selectedLeaseIds = collect(old('unit_lease_ids', []))->map(fn ($id) => (int) $id);
    $selectedUserId = old('user_id', $selectedUserId ?? null);
    $selectedPortfolioId = old('portfolio_id', $selectedPortfolioId ?? null);
    $createModePreferred = (bool) ($createModePreferred ?? false);
    $canSelectUser = (bool) ($canSelectUser ?? false);
    $isRoleManager = (bool) ($isRoleManager ?? false);
    $initialPortfolios = collect($userPortfolioMap[(string) $selectedUserId]['portfolios'] ?? []);
@endphp
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Rental portfolios</h1>
        <p class="mt-1 text-sm text-slate-600">
            @if($canSelectUser)
                Select a user and portfolio to update rental IDs, or use New / Delete to manage portfolios.
            @else
                Manage your portfolios and the rental IDs allocated to you. Your user account is fixed.
            @endif
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form
        method="POST"
        action="{{ $storeUrl }}"
        class="space-y-6"
        id="rental-portfolio-form"
        data-store-url="{{ $storeUrl }}"
    >
        @csrf
        <div id="method-spoof"></div>

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="user_id" class="mb-1 block text-sm font-medium">
                    {{ $canSelectUser ? 'Allocate to user *' : 'User' }}
                </label>
                @if($canSelectUser)
                    <select
                        name="user_id"
                        id="user_id"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                        <option value="">Select user…</option>
                        @foreach($users as $user)
                            @php
                                $optionPortfolios = $userPortfolioMap[(string) $user->id]['portfolios'] ?? [];
                            @endphp
                            <option
                                value="{{ $user->id }}"
                                data-portfolios="{{ json_encode($optionPortfolios) }}"
                                @selected((string) $selectedUserId === (string) $user->id)
                            >
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                @else
                    @php
                        $lockedUser = $users->first();
                        $optionPortfolios = $userPortfolioMap[(string) $lockedUser?->id]['portfolios'] ?? [];
                    @endphp
                    <input type="hidden" name="user_id" id="user_id" value="{{ $lockedUser?->id }}" data-portfolios="{{ json_encode($optionPortfolios) }}">
                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                        {{ $lockedUser?->name }} ({{ $lockedUser?->email }})
                    </p>
                @endif
                @error('user_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="portfolio_picker" class="mb-1 block text-sm font-medium">Portfolio</label>
                <div class="flex gap-2">
                    <select
                        id="portfolio_picker"
                        class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        @disabled(! $selectedUserId || ($initialPortfolios->isEmpty() && ! $createModePreferred))
                    >
                        @if(! $selectedUserId)
                            <option value="">Select user first…</option>
                        @elseif($createModePreferred || $initialPortfolios->isEmpty())
                            <option value="">{{ $initialPortfolios->isEmpty() ? 'No portfolios yet — click New' : 'Select portfolio…' }}</option>
                            @foreach($initialPortfolios as $portfolio)
                                <option
                                    value="{{ $portfolio['id'] }}"
                                    data-destroy-url="{{ $portfolio['destroy_url'] }}"
                                    data-update-url="{{ $portfolio['update_url'] }}"
                                    data-name="{{ $portfolio['name'] }}"
                                    data-lease-ids="{{ json_encode($portfolio['unit_lease_ids']) }}"
                                >
                                    {{ $portfolio['name'] }}
                                </option>
                            @endforeach
                        @else
                            <option value="">Select portfolio…</option>
                            @foreach($initialPortfolios as $portfolio)
                                <option
                                    value="{{ $portfolio['id'] }}"
                                    data-destroy-url="{{ $portfolio['destroy_url'] }}"
                                    data-update-url="{{ $portfolio['update_url'] }}"
                                    data-name="{{ $portfolio['name'] }}"
                                    data-lease-ids="{{ json_encode($portfolio['unit_lease_ids']) }}"
                                    @selected((string) $selectedPortfolioId === (string) $portfolio['id'] || (! $selectedPortfolioId && $loop->first))
                                >
                                    {{ $portfolio['name'] }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <button
                        type="button"
                        id="portfolio-new"
                        class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                        @disabled(! $selectedUserId)
                    >
                        New
                    </button>
                    <button
                        type="button"
                        id="portfolio-cancel"
                        class="{{ $createModePreferred && $initialPortfolios->isNotEmpty() ? '' : 'hidden' }} shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        id="portfolio-delete"
                        class="shrink-0 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                        @disabled($createModePreferred || ! $selectedPortfolioId)
                    >
                        Delete
                    </button>
                </div>
            </div>
            <div>
                <label for="name" class="mb-1 block text-sm font-medium">Portfolio name *</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    required
                    maxlength="100"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    placeholder="Unique portfolio name"
                >
                @error('name')
                    <p id="name-error" class="mt-1 text-xs text-red-600" data-rejected-name="{{ old('name') }}">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <label class="block text-sm font-medium">All rental IDs *</label>
                <span class="text-xs text-slate-500" id="lease-count">{{ $leases->count() }} total</span>
            </div>
            <div class="max-h-[28rem] overflow-x-auto overflow-y-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm" id="rental-ids-table">
                    <thead class="sticky top-0 bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold">
                                <span class="sr-only">Select</span>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="rental_id" data-sort-type="number">
                                    Rental ID <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="workspace" data-sort-type="text">
                                    Workspace <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="property" data-sort-type="text">
                                    Property <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="unit" data-sort-type="text">
                                    Unit <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="tenant" data-sort-type="text">
                                    Tenant <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                            <th class="px-3 py-2 text-left font-semibold">
                                <button type="button" class="inline-flex items-center gap-1 hover:text-slate-900" data-sort-key="status" data-sort-type="text">
                                    Status <span class="sort-indicator text-xs text-slate-400"></span>
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="rental-ids-body">
                        @forelse($leases as $lease)
                            <tr
                                class="hover:bg-slate-50"
                                data-rental_id="{{ $lease->rental_id }}"
                                data-workspace="{{ $lease->propertyManager?->nickname ?: '' }}"
                                data-property="{{ $lease->propertyNickName() }}"
                                data-unit="{{ $lease->unitDisplayName() }}"
                                data-tenant="{{ $lease->tenant?->displayName() ?: 'Vacant' }}"
                                data-status="{{ $lease->leaseStatusLabel() }}"
                            >
                                <td class="px-3 py-2">
                                    <input
                                        type="checkbox"
                                        name="unit_lease_ids[]"
                                        value="{{ $lease->id }}"
                                        class="lease-checkbox"
                                        @checked($selectedLeaseIds->contains($lease->id))
                                    >
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 font-mono font-medium">{{ $lease->rentalIdLabel() }}</td>
                                <td class="px-3 py-2">{{ $lease->propertyManager?->nickname ?: '—' }}</td>
                                <td class="px-3 py-2">{{ $lease->propertyNickName() }}</td>
                                <td class="px-3 py-2">{{ $lease->unitDisplayName() }}</td>
                                <td class="px-3 py-2">{{ $lease->tenant?->displayName() ?: 'Vacant' }}</td>
                                <td class="px-3 py-2">{{ $lease->leaseStatusLabel() }}</td>
                            </tr>
                        @empty
                            <tr data-empty-row="1">
                                <td colspan="7" class="px-3 py-8 text-center text-slate-500">No rental IDs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @error('unit_lease_ids')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            @error('unit_lease_ids.*')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            id="portfolio-submit"
            disabled
            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
        >
            Create portfolio
        </button>
        <p id="portfolio-mode-hint" class="text-xs text-slate-500"></p>
    </form>

    <form method="POST" id="portfolio-delete-form" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('rental-portfolio-form');
    const userSelect = document.getElementById('user_id');
    const portfolioPicker = document.getElementById('portfolio_picker');
    const nameInput = document.getElementById('name');
    const methodSpoof = document.getElementById('method-spoof');
    const submitButton = document.getElementById('portfolio-submit');
    const newButton = document.getElementById('portfolio-new');
    const deleteButton = document.getElementById('portfolio-delete');
    const deleteForm = document.getElementById('portfolio-delete-form');
    const modeHint = document.getElementById('portfolio-mode-hint');

    if (! form || ! userSelect || ! portfolioPicker) {
        return;
    }

    const storeUrl = form.dataset.storeUrl;
    const checkboxes = () => Array.from(document.querySelectorAll('.lease-checkbox'));
    const hadValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
    const preferredPortfolioId = @json($selectedPortfolioId ? (string) $selectedPortfolioId : null);
    const createModePreferred = {{ $createModePreferred ? 'true' : 'false' }};
    const preserveNameOnLoad = {{ filled(old('name')) ? 'true' : 'false' }};
    let isCreateMode = true;
    let baselineLeaseKey = '';
    let baselineName = '';
    let portfolioIdBeforeCreate = preferredPortfolioId;
    const cancelButton = document.getElementById('portfolio-cancel');

    function selectedLeaseIds() {
        return checkboxes()
            .filter((checkbox) => checkbox.checked)
            .map((checkbox) => String(checkbox.value))
            .sort();
    }

    function leaseKey(ids) {
        return (ids || []).map(String).sort().join(',');
    }

    function syncSubmitEnabled() {
        const currentKey = leaseKey(selectedLeaseIds());
        const hasLeaseChange = currentKey !== baselineLeaseKey;
        const hasNameChange = nameInput.value.trim() !== baselineName.trim();
        const hasSelection = selectedLeaseIds().length > 0;
        const hasName = nameInput.value.trim().length > 0;

        if (isCreateMode) {
            submitButton.disabled = ! (hasName && hasSelection);
            return;
        }

        submitButton.disabled = ! (hasName && hasSelection && (hasLeaseChange || hasNameChange));
    }

    function syncActionButtons() {
        const hasUser = Boolean(userSelect.value);
        const hasExistingPortfolios = portfoliosForSelectedUser().length > 0;

        newButton.disabled = ! hasUser || isCreateMode;
        newButton.classList.toggle('hidden', isCreateMode);

        if (cancelButton) {
            const showCancel = isCreateMode && hasUser && hasExistingPortfolios;
            cancelButton.classList.toggle('hidden', ! showCancel);
            cancelButton.disabled = ! showCancel;
        }

        deleteButton.disabled = isCreateMode || ! portfolioPicker.value;
        deleteButton.classList.toggle('hidden', isCreateMode);
    }

    function setMode(createMode, updateUrl = null) {
        methodSpoof.innerHTML = '';
        isCreateMode = createMode;

        if (createMode) {
            form.action = storeUrl;
            submitButton.textContent = 'Create portfolio';
            modeHint.textContent = 'Create mode — enter a name, select rental IDs, then create. Use Cancel to go back.';
        } else {
            form.action = updateUrl;
            methodSpoof.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            submitButton.textContent = 'Update portfolio';
            modeHint.textContent = 'Update mode — change the name and/or rental IDs, then update.';
        }

        syncActionButtons();
        syncSubmitEnabled();
    }

    function applyLeaseSelection(leaseIds) {
        const selected = new Set((leaseIds || []).map((id) => String(id)));
        checkboxes().forEach((checkbox) => {
            checkbox.checked = selected.has(String(checkbox.value));
        });
        baselineLeaseKey = leaseKey(Array.from(selected));
        syncSubmitEnabled();
    }

    function portfoliosForSelectedUser() {
        if (! userSelect.value) {
            return [];
        }

        let raw = userSelect.getAttribute('data-portfolios');

        if (! raw && userSelect.options && userSelect.selectedIndex >= 0) {
            raw = userSelect.options[userSelect.selectedIndex]?.getAttribute('data-portfolios');
        }

        try {
            const parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            console.error('Unable to read portfolios for user', error);
            return [];
        }
    }

    function fillPortfolioPicker(preferredId = null, forceEmptySelection = false) {
        const portfolios = portfoliosForSelectedUser();
        portfolioPicker.innerHTML = '';

        if (! userSelect.value) {
            portfolioPicker.disabled = true;
            portfolioPicker.appendChild(new Option('Select user first…', ''));
            syncActionButtons();
            return [];
        }

        if (! portfolios.length) {
            portfolioPicker.disabled = true;
            portfolioPicker.appendChild(new Option('No portfolios yet — click New', ''));
            syncActionButtons();
            return [];
        }

        portfolioPicker.disabled = false;
        portfolioPicker.appendChild(new Option('Select portfolio…', ''));

        portfolios.forEach((portfolio) => {
            const option = new Option(portfolio.name, String(portfolio.id));
            option.dataset.destroyUrl = portfolio.destroy_url || '';
            option.dataset.updateUrl = portfolio.update_url || '';
            option.dataset.name = portfolio.name || '';
            option.dataset.leaseIds = JSON.stringify(portfolio.unit_lease_ids || []);
            portfolioPicker.appendChild(option);
        });

        if (forceEmptySelection) {
            portfolioPicker.value = '';
        } else if (preferredId && portfolios.some((portfolio) => String(portfolio.id) === String(preferredId))) {
            portfolioPicker.value = String(preferredId);
        } else {
            portfolioPicker.value = String(portfolios[0].id);
        }

        syncActionButtons();
        return portfolios;
    }

    function enterCreateMode(clearName = true, rememberCurrent = true) {
        if (rememberCurrent && portfolioPicker.value) {
            portfolioIdBeforeCreate = portfolioPicker.value;
        }

        portfolioPicker.innerHTML = '';
        portfolioPicker.disabled = true;
        portfolioPicker.appendChild(new Option('New portfolio', ''));

        if (clearName) {
            nameInput.value = '';
        }

        baselineName = '';
        applyLeaseSelection([]);
        setMode(true);
        syncActionButtons();
    }

    function cancelCreateMode() {
        const portfolios = portfoliosForSelectedUser();

        if (! portfolios.length) {
            enterCreateMode(true, false);
            return;
        }

        fillPortfolioPicker(portfolioIdBeforeCreate);
        loadSelectedPortfolio(false);
        clearStaleNameErrors(true);
    }

    function loadSelectedPortfolio(preserveName = false) {
        const portfolios = portfoliosForSelectedUser();
        const option = portfolioPicker.options[portfolioPicker.selectedIndex];
        const portfolioId = portfolioPicker.value;

        if (! userSelect.value) {
            fillPortfolioPicker();
            if (! preserveName) {
                nameInput.value = '';
            }
            baselineName = '';
            applyLeaseSelection([]);
            setMode(true);
            return;
        }

        if (! portfolios.length) {
            fillPortfolioPicker();
            if (! preserveName) {
                nameInput.value = '';
            }
            baselineName = '';
            applyLeaseSelection([]);
            setMode(true);
            return;
        }

        if (! portfolioId || ! option) {
            if (! preserveName) {
                nameInput.value = '';
            }
            baselineName = '';
            applyLeaseSelection([]);
            setMode(true);
            return;
        }

        let leaseIds = [];
        try {
            leaseIds = JSON.parse(option.dataset.leaseIds || '[]');
        } catch (error) {
            leaseIds = [];
        }

        const originalName = option.dataset.name || option.textContent || '';

        if (! preserveName) {
            nameInput.value = originalName;
        }

        baselineName = originalName.trim();
        applyLeaseSelection(leaseIds);
        setMode(false, option.dataset.updateUrl);
    }

    function onUserChanged() {
        if (! userSelect.value) {
            fillPortfolioPicker();
            nameInput.value = '';
            applyLeaseSelection([]);
            setMode(true);
            return;
        }

        const portfolios = fillPortfolioPicker();

        if (! portfolios.length) {
            enterCreateMode(true);
            return;
        }

        loadSelectedPortfolio(false);
    }

    if (userSelect.tagName === 'SELECT') {
        userSelect.addEventListener('change', onUserChanged);
    }

    portfolioPicker.addEventListener('change', function () {
        loadSelectedPortfolio(false);
    });

    newButton.addEventListener('click', function () {
        if (! userSelect.value) {
            return;
        }
        enterCreateMode(true, true);
        nameInput.focus();
    });

    cancelButton?.addEventListener('click', function () {
        cancelCreateMode();
    });

    deleteButton.addEventListener('click', function () {
        const option = portfolioPicker.options[portfolioPicker.selectedIndex];
        const destroyUrl = option?.dataset?.destroyUrl;

        if (! destroyUrl || isCreateMode || ! option.value) {
            return;
        }

        if (! window.confirm('Delete portfolio "' + (option.dataset.name || option.textContent) + '"? This cannot be undone.')) {
            return;
        }

        deleteForm.action = destroyUrl;
        deleteForm.submit();
    });

    checkboxes().forEach((checkbox) => {
        checkbox.addEventListener('change', syncSubmitEnabled);
    });

    nameInput.addEventListener('input', function () {
        syncSubmitEnabled();
        clearStaleNameErrors();
    });
    nameInput.addEventListener('change', syncSubmitEnabled);

    const rejectedNameOnLoad = (document.getElementById('name-error')?.dataset.rejectedName || '').trim();

    function clearStaleNameErrors(force = false) {
        if (! force && (! rejectedNameOnLoad || nameInput.value.trim() === rejectedNameOnLoad)) {
            return;
        }

        document.getElementById('name-error')?.remove();

        document.querySelectorAll('#validation-errors [data-error-field="name"]').forEach((item) => {
            item.remove();
        });

        const validationErrors = document.getElementById('validation-errors');
        if (validationErrors && ! validationErrors.querySelector('li')) {
            validationErrors.remove();
        }
    }

    form.addEventListener('submit', function (event) {
        if (submitButton.disabled) {
            event.preventDefault();
            return;
        }

        if (! isCreateMode && ! window.confirm('Save changes to this portfolio?')) {
            event.preventDefault();
        }
    });

    // Initial state
    if (userSelect.value) {
        if (createModePreferred || (hadValidationErrors && ! preferredPortfolioId)) {
            enterCreateMode(! preserveNameOnLoad);
        } else {
            fillPortfolioPicker(preferredPortfolioId);
            if (portfolioPicker.value) {
                loadSelectedPortfolio(preserveNameOnLoad);
            } else {
                enterCreateMode(! preserveNameOnLoad);
            }
        }
    } else {
        setMode(true);
        baselineLeaseKey = '';
        baselineName = '';
        syncSubmitEnabled();
        syncActionButtons();
    }

    // Sortable table
    const tbody = document.getElementById('rental-ids-body');
    let currentSortKey = null;
    let currentSortDir = 'asc';

    document.querySelectorAll('[data-sort-key]').forEach((button) => {
        button.addEventListener('click', function () {
            const key = button.dataset.sortKey;
            const type = button.dataset.sortType || 'text';

            if (currentSortKey === key) {
                currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortKey = key;
                currentSortDir = 'asc';
            }

            const rows = Array.from(tbody.querySelectorAll('tr')).filter((row) => ! row.dataset.emptyRow);
            rows.sort((a, b) => {
                let aVal = a.getAttribute('data-' + key) || '';
                let bVal = b.getAttribute('data-' + key) || '';

                if (type === 'number') {
                    aVal = Number(aVal) || 0;
                    bVal = Number(bVal) || 0;
                    return currentSortDir === 'asc' ? aVal - bVal : bVal - aVal;
                }

                aVal = String(aVal).toLowerCase();
                bVal = String(bVal).toLowerCase();
                if (aVal < bVal) return currentSortDir === 'asc' ? -1 : 1;
                if (aVal > bVal) return currentSortDir === 'asc' ? 1 : -1;
                return 0;
            });

            rows.forEach((row) => tbody.appendChild(row));
            document.querySelectorAll('.sort-indicator').forEach((el) => {
                el.textContent = '';
            });
            button.querySelector('.sort-indicator').textContent = currentSortDir === 'asc' ? '▲' : '▼';
        });
    });
});
</script>
@endsection
