@php
    $unit = $unit ?? null;
    $lockProperty = $lockProperty ?? false;
    $leaseMode = $leaseMode ?? ($unit ? 'view' : 'edit');
    $rentalRecordEdit = $rentalRecordEdit ?? false;
    $isCurrentRentalRecord = $isCurrentRentalRecord ?? false;
    $deletedLease = ($lease ?? null)?->property_deleted ?? false;
    $canStartNewFromDeleted = $canStartNewFromDeleted ?? false;
    $existingActiveLease = $existingActiveLease ?? null;
    $archivedPropertyNick = $archivedPropertyNick ?? null;
    $archivedPropertyName = $archivedPropertyName ?? null;
    $utilityProfileId = $utilityProfileId ?? null;
    $lockedPropertyId = old('property_id', $unit?->property_id ?? $selectedPropertyId ?? null);
    $monthToMonth = filter_var(old('month_to_month', $unit?->month_to_month), FILTER_VALIDATE_BOOLEAN);
    $leaseDeactivated = filter_var(old('lease_deactivated', $unit?->lease_deactivated), FILTER_VALIDATE_BOOLEAN);
    $leaseStart = old('lease_start_date', optional($unit?->lease_start_date)->format('Y-m-d'));
    $leaseEnd = old('lease_end_date', optional($unit?->lease_end_date)->format('Y-m-d'));
    $monthToMonthStart = old('month_to_month_start_date', optional($unit?->month_to_month_start_date)->format('Y-m-d'));
    $leaseDeactivatedOn = old('lease_deactivated_on', optional($unit?->lease_deactivated_on)->format('Y-m-d'));
    $leaseEndReason = $unit?->lease_end_reason;
    $leaseStatus = \App\Models\Unit::leaseStatus(
        $monthToMonth,
        $leaseStart,
        $leaseEnd,
        leaseDeactivated: $leaseDeactivated,
        monthToMonthStartDate: $monthToMonthStart,
    );
    $leaseStatusLabel = match ($leaseStatus) {
        'active' => 'Active',
        'expired' => 'Expired',
        'upcoming' => 'Upcoming',
        default => 'Inactive',
    };
    $leaseStatusClasses = match ($leaseStatus) {
        'active' => 'bg-emerald-100 text-emerald-800',
        'expired' => 'bg-red-100 text-red-800',
        'upcoming' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-200 text-slate-700',
    };
    if ($deletedLease) {
        $leaseStatus = 'deleted_prop';
        $leaseStatusLabel = 'Deleted';
        $leaseStatusClasses = 'bg-slate-200 text-slate-700';
    }
    $leaseLocked = $unit?->isLeaseLocked() ?? false;
    $canStartOrRenew = $unit?->canStartOrRenewLease() ?? false;
    $isRenewing = $leaseMode === 'renew';
    $isEditing = in_array($leaseMode, ['renew', 'new', 'edit'], true);
    $fieldsReadonly = ! $isEditing || $deletedLease;
    $tenantLocked = $isRenewing || $fieldsReadonly;
    $from = $from ?? null;
    $leaseReturnQuery = \App\Support\LeaseScreenReturn::query($from);
    $backUrl = $backUrl ?? \App\Support\LeaseScreenReturn::backUrl($from);
    $backLabel = $backLabel ?? 'Back';
    $managers = $managers ?? collect();
@endphp
<div
    class="space-y-4"
    data-unit-lease-form
    data-lease-locked="{{ $leaseLocked ? '1' : '0' }}"
    data-lease-deactivated="{{ ($leaseDeactivated && ! $isRenewing) ? '1' : '0' }}"
    data-current-rental-id="{{ $unit?->unit_custom_id }}"
    data-month-to-month-current="{{ $monthToMonth ? '1' : '0' }}"
    data-lease-end-current="{{ $leaseEnd }}"
>
    <div class="flex flex-wrap items-center gap-3">
        <div class="mr-auto flex items-center gap-2">
            <span class="text-sm font-medium text-slate-600">Lease status</span>
            <span
                data-rental-status
                data-status="{{ $leaseStatus }}"
                class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $leaseStatusClasses }}"
            >
                {{ $leaseStatusLabel }}
            </span>
        </div>

        @if($isEditing)
            <input type="hidden" name="editing" value="1">
            @unless($rentalRecordEdit)
                <input type="hidden" name="rental_id_action" value="" data-rental-id-action>
            @endunless
            @unless($deletedLease)
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            @endunless
            @if($deletedLease && $lease)
                <a href="{{ route('property-details.rental-ids.edit', $lease) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            @elseif($unit && ! $rentalRecordEdit)
                <a href="{{ route('units.edit', ['unit' => $unit, ...$leaseReturnQuery]) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            @endif
        @elseif($deletedLease && $lease)
            <a
                href="{{ route('property-details.rental-ids.edit', ['unitLease' => $lease, 'lease_mode' => 'edit']) }}"
                class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover"
            >
                Edit
            </a>
            @include('units.partials.import-invoices-button')
        @elseif($unit)
            <a
                href="{{ route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit', ...$leaseReturnQuery]) }}"
                class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover"
            >
                Edit
            </a>
            @include('units.partials.import-invoices-button')
        @endif

        @if($deletedLease && $isEditing)
            <button
                type="submit"
                form="start-new-lease"
                @disabled(! $canStartNewFromDeleted)
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
                onclick="return confirm('Start a new lease with a new lease ID? The deleted lease ID cannot be reused.')"
            >
                New Lease
            </button>
        @elseif($unit && $isEditing && ! $rentalRecordEdit)
            <button
                type="submit"
                form="start-new-lease"
                @disabled(! $canStartOrRenew)
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
                onclick="return confirm('Start a new lease? This clears the tenant, dates, month-to-month settings, deactivation, and lease documents. You can keep or replace the lease ID when you save.')"
            >
                New Lease
            </button>

            @if($canStartOrRenew)
                <a
                    href="{{ route('units.edit', ['unit' => $unit, 'lease_mode' => 'renew', ...$leaseReturnQuery]) }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100"
                >
                    Renew Lease
                </a>
            @else
                <button type="button" disabled class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 opacity-50">
                    Renew Lease
                </button>
            @endif
        @endif

        @if($unit && ! $rentalRecordEdit && ! in_array($leaseMode, ['new', 'renew'], true))
            @if($isEditing && $unit->canDeleteCurrentLease())
                <button
                    type="submit"
                    form="delete-lease"
                    class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                    onclick="return confirm('Delete this lease? It cannot be reactivated. The lease ID will be marked Deleted.')"
                >
                    Delete Lease
                </button>
            @endif

            @if($isEditing && $unit->canDeactivateCurrentLease())
                <button
                    type="button"
                    data-deactivate-lease
                    class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                >
                    Deactivate Lease
                </button>
            @endif
        @endif

        <a href="{{ $backUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">{{ $backLabel }}</a>
    </div>

    @if($isRenewing)
        <input type="hidden" name="renewing" value="1">
        <p class="rounded-lg border border-cyan-200 bg-brand-soft px-3 py-2 text-sm text-slate-800">
            Renewing lease — tenant stays the same. Enter the new dates, then save.
        </p>
    @elseif($leaseMode === 'new' && $isEditing)
        <p class="rounded-lg border border-cyan-200 bg-brand-soft px-3 py-2 text-sm text-slate-800">
            Starting a new lease — choose the tenant and dates, then save.
        </p>
    @elseif($deletedLease && $leaseMode === 'edit' && $isEditing)
        <p class="rounded-lg border border-cyan-200 bg-brand-soft px-3 py-2 text-sm text-slate-800">
            This lease ID is Deleted and cannot be reactivated. Start a new lease to issue a new lease ID.
        </p>
    @elseif($leaseMode === 'edit' && $isEditing)
        <p class="rounded-lg border border-cyan-200 bg-brand-soft px-3 py-2 text-sm text-slate-800">
            Editing lease — you can update this lease, or choose New, Renew{{ $unit->canDeactivateCurrentLease() ? ', or Deactivate' : ($unit->canDeleteCurrentLease() ? ', or Delete' : '') }}.
        </p>
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium">Property *</label>
            @if($lockProperty)
                <input type="hidden" name="property_id" value="{{ $lockedPropertyId }}">
                <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">
                    {{ $property?->building_nick_name ?? $archivedPropertyNick ?? $properties->first()?->building_nick_name ?? 'None' }}
                    —
                    {{ $property?->building_name ?? $archivedPropertyName ?? $properties->first()?->building_name ?? 'Standalone' }}
                </p>
            @else
                <select name="property_id" required @disabled($fieldsReadonly) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                    <option value="">Select…</option>
                    @foreach($properties as $optionProperty)
                        <option value="{{ $optionProperty->id }}" @selected($lockedPropertyId == $optionProperty->id)>
                            {{ $optionProperty->building_nick_name }} — {{ $optionProperty->building_name }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Manager *</label>
            <select name="manager_id" id="manager_id" required @disabled($fieldsReadonly) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                <option value="">Select…</option>
                @foreach($managers as $manager)
                    <option value="{{ $manager->id }}" @selected(old('manager_id', $unit?->manager_id) == $manager->id)>
                        {{ $manager->name }}
                    </option>
                @endforeach
            </select>
            @if($fieldsReadonly)
                <input type="hidden" name="manager_id" value="{{ old('manager_id', $unit?->manager_id) }}">
            @endif
            @if($managers->isEmpty())
                <p class="mt-1 text-xs text-slate-500">
                    Add managers from
                    <a href="{{ route('managers.index') }}" class="font-medium text-brand-hover hover:underline">SetUp → Properties → Managers</a>
                    first.
                </p>
            @endif
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Landlord *</label>
            <select name="landlord_id" id="landlord_id" required @disabled($fieldsReadonly) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                <option value="">Select…</option>
                @foreach($landlords as $landlord)
                    <option value="{{ $landlord->id }}" @selected(old('landlord_id', $unit?->landlord_id) == $landlord->id)>
                        {{ $landlord->unique_code }} — {{ $landlord->displayName() }}
                    </option>
                @endforeach
            </select>
            @if($fieldsReadonly)
                <input type="hidden" name="landlord_id" value="{{ old('landlord_id', $unit?->landlord_id) }}">
            @endif
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Landlord bank account</label>
            <select name="landlord_bank_account_id" @disabled($fieldsReadonly) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                <option value="">—</option>
                @foreach($landlords as $landlord)
                    @foreach($landlord->bankAccounts as $account)
                        <option value="{{ $account->id }}" @selected(old('landlord_bank_account_id', $unit?->landlord_bank_account_id) == $account->id)>
                            {{ $landlord->unique_code }} · {{ $account->label() }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            @if($fieldsReadonly)
                <input type="hidden" name="landlord_bank_account_id" value="{{ old('landlord_bank_account_id', $unit?->landlord_bank_account_id) }}">
            @endif
        </div>
        <div class="md:col-span-2">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-[12rem] flex-1">
                    <label class="mb-1 block text-sm font-medium">Tenant</label>
                    <select name="tenant_id" @disabled($tenantLocked) class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                        <option value="">Vacant</option>
                        @foreach($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected(old('tenant_id', $unit?->tenant_id) == $tenant->id)>
                                {{ $tenant->displayName() }}
                            </option>
                        @endforeach
                    </select>
                    @if($tenantLocked)
                        <input type="hidden" name="tenant_id" value="{{ old('tenant_id', $unit?->tenant_id) }}">
                    @endif
                </div>
                @php
                    $forBusiness = filter_var(old('for_business', $unit?->for_business), FILTER_VALIDATE_BOOLEAN);
                    $businessName = old('business_name', $unit?->business_name);
                @endphp
                <label class="inline-flex items-center gap-2 pb-2 text-sm {{ $fieldsReadonly ? 'opacity-70' : '' }}">
                    @if($fieldsReadonly)
                        <input type="hidden" name="for_business" value="{{ $forBusiness ? '1' : '0' }}">
                        <input type="checkbox" data-for-business @checked($forBusiness) disabled>
                    @else
                        <input type="hidden" name="for_business" value="0">
                        <input
                            type="checkbox"
                            name="for_business"
                            value="1"
                            data-for-business
                            @checked($forBusiness)
                        >
                    @endif
                    For a business
                </label>
                <div data-business-name-wrap class="min-w-[12rem] flex-1 {{ $forBusiness ? '' : 'hidden' }}">
                    <label class="mb-1 block text-sm font-medium">Business name</label>
                    @if($fieldsReadonly)
                        <input type="hidden" name="business_name" value="{{ $businessName }}">
                        <input
                            type="text"
                            data-business-name
                            value="{{ $businessName }}"
                            readonly
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm"
                        >
                    @else
                        <input
                            type="text"
                            name="business_name"
                            data-business-name
                            value="{{ $businessName }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                    @endif
                    @error('business_name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    @if($unit?->unit_name)
        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Property Name: <span class="font-medium text-slate-800">{{ $unit->unit_name }}</span>
            <span class="text-slate-500">— edit on the property page</span>
        </p>
    @endif
    @unless($unit?->unit_address)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            No billing ref set yet. Add it on the property page before activating a lease.
        </p>
    @endunless
    @error('unit_address')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror

    <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Lease</h2>
            <p class="mt-1 text-xs text-slate-500">
            @if($deletedLease)
                This lease ID is Deleted and cannot be reactivated.
                @if($isEditing)
                    Start a new lease to issue a new lease ID.
                @else
                    Click Edit to start a new lease with a new lease ID.
                @endif
            @elseif($rentalRecordEdit)
                Editing this lease ID record. Save writes this ID’s lease details
                @if($isCurrentRentalRecord)
                    and the current unit lease.
                @else
                    without changing the unit’s current lease ID.
                @endif
            @else
                Active leases open read-only. Click Edit to change the lease, or to start a new lease, renew, or deactivate.
            @endif
        </p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
            <p class="font-medium text-slate-800">Lease ID</p>
            <p class="mt-1 font-mono text-slate-700">{{ $unit?->rentalIdLabel() ?? 'Not set yet' }}</p>
        </div>

        @php
            $utilityProfiles = $utilityProfiles ?? collect();
            $selectedProfileId = old('utility_profile_id', $utilityProfileId ?? $unit?->currentLease()?->utility_profile_id);
        @endphp
        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
            <label for="utility_profile_id" class="mb-1 block text-sm font-medium">Utility profile</label>
            <select
                id="utility_profile_id"
                name="utility_profile_id"
                @disabled($fieldsReadonly)
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50"
            >
                <option value="">— Select a profile —</option>
                @foreach($utilityProfiles as $utilityProfile)
                    <option value="{{ $utilityProfile->id }}" @selected((string) $selectedProfileId === (string) $utilityProfile->id)>
                        {{ $utilityProfile->name }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">
                You can change this during a lease. New invoices use the current profile; past invoices stay as billed.
            </p>
            @if($utilityProfiles->isEmpty())
                <p class="mt-1 text-xs text-amber-800">
                    Create a utility profile under your user menu first.
                </p>
            @endif
            @error('utility_profile_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror

            @php
                $savedNoteLines = $noteLines ?? collect();
                $oldNoteLines = old('note_lines');

                if (is_array($oldNoteLines)) {
                    $noteLineRows = $oldNoteLines !== [] ? $oldNoteLines : [[]];
                } elseif ($savedNoteLines->isNotEmpty()) {
                    $noteLineRows = $savedNoteLines
                        ->map(fn ($line): array => [
                            'noted_on' => optional($line->noted_on)->format('Y-m-d'),
                            'amount' => $line->amount,
                            'note' => $line->note,
                        ])
                        ->all();
                } else {
                    $noteLineRows = [[]];
                }

                $debitTypes = $debitTypes ?? collect();
                $creditTypes = $creditTypes ?? collect();
                $savedDefaultLines = $defaultLines ?? collect();
                $oldDefaultLines = old('default_lines');

                if (is_array($oldDefaultLines)) {
                    $defaultLineRows = $oldDefaultLines !== [] ? $oldDefaultLines : [[]];
                } elseif ($savedDefaultLines->isNotEmpty()) {
                    $defaultLineRows = $savedDefaultLines
                        ->map(fn ($line): array => [
                            'kind' => $line->kind instanceof \App\Enums\JournalKind ? $line->kind->value : (string) $line->kind,
                            'journal_type_id' => $line->journal_type_id,
                            'amount' => $line->amount,
                        ])
                        ->all();
                } else {
                    $defaultLineRows = [[]];
                }
            @endphp
            <div
                class="mt-3 space-y-2"
                data-lease-note-lines
                data-next-index="{{ count($noteLineRows) }}"
            >
                <div>
                    <p class="text-sm font-medium text-slate-800">Notes</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Dated amounts and notes for this lease ID.
                    </p>
                </div>
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-2 py-2">Date</th>
                                <th class="px-2 py-2">Amount</th>
                                <th class="px-2 py-2">Note</th>
                            </tr>
                        </thead>
                        <tbody data-note-line-rows class="divide-y divide-slate-200 bg-white">
                            @foreach($noteLineRows as $i => $line)
                                @include('units.partials.note-line-row', [
                                    'index' => $i,
                                    'line' => $line,
                                    'fieldsReadonly' => $fieldsReadonly,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @unless($fieldsReadonly)
                        <button type="button" data-add-note-line class="text-sm font-medium text-slate-600 hover:underline">Add note</button>
                        <button type="button" data-remove-note-line class="text-sm font-medium text-red-600 hover:underline">Remove last line</button>
                    @endunless
                </div>
                <template data-note-line-template>
                    @include('units.partials.note-line-row', [
                        'index' => '__INDEX__',
                        'line' => [],
                        'fieldsReadonly' => false,
                    ])
                </template>
            </div>
            <div
                class="mt-3 space-y-2"
                data-lease-default-lines
                data-next-index="{{ count($defaultLineRows) }}"
            >
                <div>
                    <p class="text-sm font-medium text-slate-800">Default debits / credits</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        These lines are copied onto new invoices for this lease ID. You can still change them per invoice.
                    </p>
                </div>
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-2 py-2">Debit / Credit</th>
                                <th class="px-2 py-2">Type</th>
                                <th class="px-2 py-2">Amount</th>
                            </tr>
                        </thead>
                        <tbody data-default-line-rows class="divide-y divide-slate-200 bg-white">
                            @foreach($defaultLineRows as $i => $line)
                                @include('units.partials.default-line-row', [
                                    'index' => $i,
                                    'line' => $line,
                                    'debitTypes' => $debitTypes,
                                    'creditTypes' => $creditTypes,
                                    'fieldsReadonly' => $fieldsReadonly,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @unless($fieldsReadonly)
                        <button type="button" data-add-default-line class="text-sm font-medium text-slate-600 hover:underline">Add debit / credit line</button>
                        <button type="button" data-remove-default-line class="text-sm font-medium text-red-600 hover:underline">Remove last line</button>
                    @endunless
                </div>
                <template data-default-line-template>
                    @include('units.partials.default-line-row', [
                        'index' => '__INDEX__',
                        'line' => [],
                        'debitTypes' => $debitTypes,
                        'creditTypes' => $creditTypes,
                        'fieldsReadonly' => false,
                    ])
                </template>
                <script type="application/json" data-debit-types>@json($debitTypes->map(fn ($type) => ['id' => $type->id, 'name' => $type->name])->values())</script>
                <script type="application/json" data-credit-types>@json($creditTypes->map(fn ($type) => ['id' => $type->id, 'name' => $type->name])->values())</script>
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Lease start date</label>
                @if($fieldsReadonly)
                    <input type="hidden" name="lease_start_date" value="{{ $leaseStart }}">
                    <input
                        type="date"
                        data-lease-start
                        value="{{ $leaseStart }}"
                        readonly
                        disabled
                        class="w-36 rounded-lg border border-slate-300 bg-slate-50 px-2 py-1.5 text-sm"
                    >
                @else
                    <input
                        type="date"
                        name="lease_start_date"
                        data-lease-start
                        value="{{ $leaseStart }}"
                        class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
                    >
                @endif
                @error('lease_start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Lease end date</label>
                @if($fieldsReadonly)
                    <input type="hidden" name="lease_end_date" value="{{ $leaseEnd }}">
                    <input
                        type="date"
                        data-lease-end
                        value="{{ $leaseEnd }}"
                        readonly
                        disabled
                        class="w-36 rounded-lg border border-slate-300 bg-slate-50 px-2 py-1.5 text-sm"
                    >
                @else
                    <input
                        type="date"
                        name="lease_end_date"
                        data-lease-end
                        value="{{ $leaseEnd }}"
                        class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
                    >
                @endif
                @error('lease_end_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="pb-1.5">
                <p class="text-sm text-slate-600">
                    Duration:
                    <span data-lease-duration class="font-semibold text-slate-900">—</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-4">
            <label class="inline-flex items-center gap-2 pb-1.5 text-sm {{ $fieldsReadonly ? 'opacity-70' : '' }}">
                @if($fieldsReadonly)
                    <input type="hidden" name="month_to_month" value="{{ $monthToMonth ? '1' : '0' }}">
                    <input type="checkbox" data-month-to-month @checked($monthToMonth) disabled>
                @else
                    <input type="hidden" name="month_to_month" value="0">
                    <input
                        type="checkbox"
                        name="month_to_month"
                        value="1"
                        data-month-to-month
                        @checked($monthToMonth)
                    >
                @endif
                Month to month
            </label>

            <div data-m2m-start-wrap class="{{ $monthToMonth ? '' : 'hidden' }}">
                <label class="mb-1 block text-sm font-medium">Month to month start date</label>
                @if($fieldsReadonly)
                    <input type="hidden" name="month_to_month_start_date" value="{{ $monthToMonthStart }}">
                    <input
                        type="date"
                        data-m2m-start
                        value="{{ $monthToMonthStart }}"
                        readonly
                        class="w-36 rounded-lg border border-slate-300 bg-slate-50 px-2 py-1.5 text-sm"
                    >
                @else
                    <input
                        type="date"
                        name="month_to_month_start_date"
                        data-m2m-start
                        value="{{ $monthToMonthStart }}"
                        @disabled(! $monthToMonth)
                        class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm disabled:bg-slate-50"
                    >
                @endif
                @error('month_to_month_start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            @if($rentalRecordEdit)
                <div>
                    <label class="mb-1 block text-sm font-medium">Deactivated</label>
                    <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm {{ ($existingActiveLease && $leaseDeactivated) || $fieldsReadonly ? 'opacity-70' : '' }}">
                        @if(($existingActiveLease && $leaseDeactivated) || $fieldsReadonly)
                            <input type="hidden" name="lease_deactivated" value="{{ $leaseDeactivated ? '1' : '0' }}">
                            <input type="checkbox" @checked($leaseDeactivated) disabled>
                        @else
                            <input type="hidden" name="lease_deactivated" value="0">
                            <input
                                type="checkbox"
                                name="lease_deactivated"
                                value="1"
                                @checked($leaseDeactivated)
                            >
                        @endif
                        Yes
                    </label>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Deactivation date</label>
                    <input
                        type="date"
                        name="lease_deactivated_on"
                        value="{{ $leaseDeactivatedOn }}"
                        class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
                    >
                    @error('lease_deactivated_on')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Lease end reason</label>
                    <select name="lease_end_reason" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <option value="">—</option>
                        @foreach(\App\Enums\LeaseEndReason::cases() as $reason)
                            <option value="{{ $reason->value }}" @selected(old('lease_end_reason', $leaseEndReason?->value) === $reason->value)>
                                {{ $reason->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('lease_end_reason')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <input type="hidden" name="lease_deactivated" value="{{ $leaseDeactivated ? '1' : '0' }}">
                <input type="hidden" name="lease_deactivated_on" value="{{ $leaseDeactivatedOn }}">
                <input type="hidden" name="lease_end_reason" value="{{ $leaseEndReason?->value }}">
                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                    <p class="font-medium text-slate-800">Deactivation date</p>
                    <p class="mt-1 text-slate-700">{{ $leaseDeactivatedOn ?: '—' }}</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                    <p class="font-medium text-slate-800">Lease end reason</p>
                    <p class="mt-1 text-slate-700">{{ $leaseEndReason?->label() ?: '—' }}</p>
                </div>
            @endif
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <p class="font-medium text-slate-800">Rental status</p>
                <p class="mt-1">
                    <span
                        data-rental-status
                        data-status="{{ $leaseStatus }}"
                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $leaseStatusClasses }}"
                    >
                        {{ $leaseStatusLabel }}
                    </span>
                </p>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Lease documents</label>
            <p class="mb-2 text-xs text-slate-500">PDF, JPG, PNG, DOC/DOCX up to 10 MB each.</p>

            @if($unit && (! $rentalRecordEdit || $isCurrentRentalRecord))
                <ul class="mb-3 space-y-2">
                    @forelse($unit->leaseDocuments as $document)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                            <div>
                                <p class="font-medium text-slate-800">{{ $document->original_name }}</p>
                                <p class="text-xs text-slate-500">{{ $document->humanSize() }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if($document->canPreview())
                                    <button
                                        type="button"
                                        class="text-brand-hover hover:underline"
                                        data-unit-lease-preview
                                        data-preview-url="{{ route('units.lease-documents.preview', [$unit, $document]) }}"
                                        data-preview-kind="{{ $document->previewKind() }}"
                                        data-preview-filename="{{ $document->original_name }}"
                                        data-download-url="{{ route('units.lease-documents.download', [$unit, $document]) }}"
                                    >
                                        Preview
                                    </button>
                                @endif
                                <a href="{{ route('units.lease-documents.download', [$unit, $document]) }}" class="text-brand-hover hover:underline">Download</a>
                                @if($isEditing)
                                    <button
                                        type="submit"
                                        form="remove-lease-document-{{ $document->id }}"
                                        class="text-red-600 hover:underline"
                                        onclick="return confirm('Remove this lease document?')"
                                    >
                                        Remove
                                    </button>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No lease documents yet.</li>
                    @endforelse
                </ul>
            @endif

            @if(($isEditing || ! $unit) && (! $rentalRecordEdit || $isCurrentRentalRecord))
                <div
                    data-lease-dropzone
                    class="flex cursor-pointer flex-col items-center rounded-lg border-2 border-dashed border-slate-300 bg-white p-6 text-center transition-colors hover:border-brand hover:bg-slate-50"
                >
                    <p class="text-sm font-medium text-slate-700">Drag &amp; drop lease documents here</p>
                    <p class="mt-1 text-xs text-slate-500">or click to browse</p>
                    <ul data-lease-filename-list class="mt-2 hidden space-y-1 text-sm font-semibold text-brand"></ul>
                </div>
                <input
                    type="file"
                    name="lease_documents[]"
                    data-lease-file
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,application/pdf,image/jpeg,image/png"
                    class="sr-only"
                >
                @error('lease_documents')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                @error('lease_documents.*')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        @if($deletedLease && $lease && ! $isEditing)
            <a
                href="{{ route('property-details.rental-ids.edit', ['unitLease' => $lease, 'lease_mode' => 'edit']) }}"
                class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover"
            >
                Edit
            </a>
            @include('units.partials.import-invoices-button')
        @elseif(($isEditing || ! $unit) && ! $deletedLease)
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            @include('units.partials.import-invoices-button')
        @elseif($unit && ! $rentalRecordEdit)
            <a
                href="{{ route('units.edit', ['unit' => $unit, 'lease_mode' => 'edit', ...$leaseReturnQuery]) }}"
                class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover"
            >
                Edit
            </a>
            @include('units.partials.import-invoices-button')
        @endif
        <a href="{{ $backUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">{{ $backLabel }}</a>
    </div>

    @if($unit && $isEditing && filled($unit->unit_custom_id) && ! $rentalRecordEdit)
        <div
            data-rental-id-dialog
            class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"
        >
            <div class="w-full max-w-md space-y-4 rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-slate-900">Lease ID</h2>
                <p class="text-sm text-slate-600">
                    Keep <span class="font-mono font-semibold">{{ $unit->rentalIdLabel() }}</span>
                    or issue a new lease ID for this lease?
                </p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-rental-id-keep class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Keep lease ID</button>
                    <button type="button" data-rental-id-new class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100">New lease ID</button>
                    <button type="button" data-rental-id-cancel class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
(function () {
    const root = document.querySelector('[data-unit-lease-form]');
    if (!root) return;

    const startInput = root.querySelector('[data-lease-start]');
    const endInput = root.querySelector('[data-lease-end]');
    const monthToMonth = root.querySelector('[data-month-to-month]');
    const m2mStart = root.querySelector('[data-m2m-start]');
    const m2mStartWrap = root.querySelector('[data-m2m-start-wrap]');
    const forBusiness = root.querySelector('[data-for-business]');
    const businessName = root.querySelector('[data-business-name]');
    const businessNameWrap = root.querySelector('[data-business-name-wrap]');
    const statusBadges = document.querySelectorAll('[data-rental-status]');
    const durationLabel = root.querySelector('[data-lease-duration]');
    const dropzone = root.querySelector('[data-lease-dropzone]');
    const fileInput = root.querySelector('[data-lease-file]');
    const filenameList = root.querySelector('[data-lease-filename-list]');
    const deactivateButton = root.querySelector('[data-deactivate-lease]');
    const rentalIdDialog = root.querySelector('[data-rental-id-dialog]');
    const rentalIdActionInput = root.querySelector('[data-rental-id-action]');
    const leaseForm = root.closest('form');

    function todayIso() {
        const today = new Date();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');

        return today.getFullYear() + '-' + month + '-' + day;
    }

    function parseDate(value) {
        if (!value) return null;
        const parts = value.split('-').map(Number);
        if (parts.length !== 3) return null;
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function pluralize(count, word) {
        return count + ' ' + word + (count === 1 ? '' : 's');
    }

    function formatDuration(start, end) {
        if (!start || !end || end < start) {
            return '—';
        }

        let years = end.getFullYear() - start.getFullYear();
        let months = end.getMonth() - start.getMonth();
        let days = end.getDate() - start.getDate();

        if (days < 0) {
            months -= 1;
            const previousMonth = new Date(end.getFullYear(), end.getMonth(), 0);
            days += previousMonth.getDate();
        }

        if (months < 0) {
            years -= 1;
            months += 12;
        }

        const parts = [];
        if (years > 0) parts.push(pluralize(years, 'year'));
        if (months > 0) parts.push(pluralize(months, 'month'));
        if (days > 0 || parts.length === 0) parts.push(pluralize(days, 'day'));

        return parts.join(', ');
    }

    function syncMonthToMonthFields() {
        const m2m = !!monthToMonth?.checked;

        if (m2mStartWrap) {
            m2mStartWrap.classList.toggle('hidden', !m2m);
        }

        if (m2mStart && !m2mStart.readOnly) {
            m2mStart.disabled = !m2m;
            if (m2m && !m2mStart.value) {
                m2mStart.value = endInput?.value || startInput?.value || todayIso();
            }
        }
    }

    function syncBusinessNameField() {
        const isBusiness = !!forBusiness?.checked;

        if (businessNameWrap) {
            businessNameWrap.classList.toggle('hidden', !isBusiness);
        }

        if (businessName && !businessName.readOnly) {
            businessName.disabled = !isBusiness;
        }
    }

    function refreshLeaseUi() {
        syncMonthToMonthFields();
        syncBusinessNameField();

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const m2m = !!monthToMonth?.checked;
        const leaseStart = parseDate(startInput?.value);
        const leaseEnd = parseDate(endInput?.value);
        const m2mStartDate = parseDate(m2mStart?.value);
        const locked = root.dataset.leaseLocked === '1';
        const deactivated = root.dataset.leaseDeactivated === '1';

        let leaseStatus = 'inactive';
        if (deactivated) {
            leaseStatus = 'inactive';
        } else if (locked) {
            leaseStatus = statusBadges[0]?.dataset.status || 'active';
        } else if (m2m) {
            if (m2mStartDate) {
                leaseStatus = 'active';
            }
        } else if (leaseStart && leaseEnd) {
            if (today > leaseEnd) {
                leaseStatus = 'expired';
            } else {
                leaseStatus = 'active';
            }
        }

        const labels = {
            active: 'Active',
            expired: 'Expired',
            upcoming: 'Upcoming',
            inactive: 'Inactive',
        };
        const classes = {
            active: 'bg-emerald-100 text-emerald-800',
            expired: 'bg-red-100 text-red-800',
            upcoming: 'bg-amber-100 text-amber-800',
            inactive: 'bg-slate-200 text-slate-700',
        };

        statusBadges.forEach((badge) => {
            badge.textContent = labels[leaseStatus];
            badge.dataset.status = leaseStatus;
            badge.className = 'inline-flex rounded-full px-3 py-1 text-sm font-semibold ' + classes[leaseStatus];
        });

        if (durationLabel) {
            durationLabel.textContent = m2m ? 'Month to month' : formatDuration(leaseStart, leaseEnd);
        }
    }

    deactivateButton?.addEventListener('click', () => {
        // Resolve at click time — the deactivate form is rendered after this script in the page.
        const deactivateForm = document.getElementById('deactivate-lease');
        const deactivateDateInput = document.getElementById('deactivate-lease-date');
        const deactivateReasonInput = document.getElementById('deactivate-lease-reason');
        const prematureInput = document.getElementById('deactivate-premature-confirmed');

        if (!deactivateForm || !deactivateDateInput || !deactivateReasonInput) {
            window.alert('Deactivate form is missing. Refresh the page and try again.');
            return;
        }

        const isM2m = root.dataset.monthToMonthCurrent === '1';
        const leaseEnd = root.dataset.leaseEndCurrent || '';
        const suggested = leaseEnd || todayIso();
        const entered = window.prompt('Enter the deactivation date (YYYY-MM-DD):', suggested);

        if (entered === null) {
            return;
        }

        const date = (entered || '').trim();
        if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
            window.alert('Please enter a valid date in YYYY-MM-DD format.');
            return;
        }

        let reason = 'lease_ended';
        let prematureConfirmed = '0';

        if (isM2m) {
            reason = 'month_to_month_ended';
        } else if (leaseEnd && date < leaseEnd) {
            const ok = window.confirm('This is earlier than the lease end date. Is this a premature lease cancellation?');
            if (!ok) {
                return;
            }
            reason = 'premature_cancellation';
            prematureConfirmed = '1';
        } else {
            reason = 'lease_ended';
        }

        if (!window.confirm('Save Changes? This will deactivate the lease and exit.')) {
            return;
        }

        deactivateDateInput.value = date;
        deactivateReasonInput.value = reason;
        if (prematureInput) {
            prematureInput.value = prematureConfirmed;
        }
        deactivateForm.submit();
    });

    monthToMonth?.addEventListener('change', refreshLeaseUi);
    forBusiness?.addEventListener('change', refreshLeaseUi);

    [startInput, endInput, m2mStart].forEach((el) => {
        el?.addEventListener('change', refreshLeaseUi);
        el?.addEventListener('input', refreshLeaseUi);
    });

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('border-brand', 'bg-brand-soft');
        });
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('border-brand', 'bg-brand-soft');
        });
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-brand', 'bg-brand-soft');
            if (!e.dataTransfer.files.length) {
                return;
            }

            const transfer = new DataTransfer();
            Array.from(fileInput.files || []).forEach((file) => transfer.items.add(file));
            Array.from(e.dataTransfer.files).forEach((file) => transfer.items.add(file));
            fileInput.files = transfer.files;
            showFilenames();
        });
        fileInput.addEventListener('change', showFilenames);
    }

    function showFilenames() {
        if (!filenameList) {
            return;
        }

        filenameList.innerHTML = '';

        if (!fileInput?.files?.length) {
            filenameList.classList.add('hidden');
            return;
        }

        Array.from(fileInput.files).forEach((file) => {
            const item = document.createElement('li');
            item.textContent = file.name;
            filenameList.appendChild(item);
        });

        filenameList.classList.remove('hidden');
    }

    function openRentalIdDialog() {
        if (!rentalIdDialog) {
            return;
        }

        rentalIdDialog.classList.remove('hidden');
        rentalIdDialog.classList.add('flex');
    }

    function closeRentalIdDialog() {
        if (!rentalIdDialog) {
            return;
        }

        rentalIdDialog.classList.add('hidden');
        rentalIdDialog.classList.remove('flex');
    }

    function submitWithRentalIdAction(action) {
        if (rentalIdActionInput) {
            rentalIdActionInput.value = action;
        }

        closeRentalIdDialog();
        leaseForm?.submit();
    }

    leaseForm?.addEventListener('submit', (event) => {
        if (!rentalIdDialog || !rentalIdActionInput) {
            return;
        }

        if (rentalIdActionInput.value === 'keep' || rentalIdActionInput.value === 'new') {
            return;
        }

        const currentId = (root.dataset.currentRentalId || '').trim();

        if (currentId === '') {
            return;
        }

        event.preventDefault();
        openRentalIdDialog();
    });

    rentalIdDialog?.querySelector('[data-rental-id-keep]')?.addEventListener('click', () => {
        submitWithRentalIdAction('keep');
    });
    rentalIdDialog?.querySelector('[data-rental-id-new]')?.addEventListener('click', () => {
        submitWithRentalIdAction('new');
    });
    rentalIdDialog?.querySelector('[data-rental-id-cancel]')?.addEventListener('click', () => {
        closeRentalIdDialog();
    });

    refreshLeaseUi();
})();
</script>
