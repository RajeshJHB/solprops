@php
    $unit = $unit ?? null;
    $lockProperty = $lockProperty ?? false;
    $leaseMode = $leaseMode ?? ($unit ? 'view' : 'edit');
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
    $leaseLocked = $unit?->isLeaseLocked() ?? false;
    $canStartOrRenew = $unit?->canStartOrRenewLease() ?? false;
    $isRenewing = $leaseMode === 'renew';
    $isEditing = in_array($leaseMode, ['renew', 'new', 'edit'], true) && ! $leaseLocked;
    $fieldsReadonly = ! $isEditing;
    $tenantLocked = $isRenewing || $fieldsReadonly;
    $backUrl = $backUrl ?? (
        $property && $property->unit_configuration === \App\Enums\UnitConfiguration::Multiple
            ? route('property-details.show', $property)
            : route('property-details.index')
    );
    $backLabel = $backLabel ?? 'Back';
@endphp
<div
    class="space-y-4"
    data-unit-lease-form
    data-lease-locked="{{ $leaseLocked ? '1' : '0' }}"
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
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            @if($unit && $leaseMode !== 'edit')
                <a href="{{ route('units.edit', $unit) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            @endif
        @endif

        @if($unit)
            <button
                type="submit"
                form="start-new-lease"
                @disabled(! $canStartOrRenew)
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50"
                onclick="return confirm('Start a new lease? This clears the tenant, dates, month-to-month settings, deactivation, rental ID, and lease documents.')"
            >
                New Lease
            </button>

            @if($canStartOrRenew)
                <a
                    href="{{ route('units.edit', ['unit' => $unit, 'lease_mode' => 'renew']) }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100"
                >
                    Renew Lease
                </a>
            @else
                <button type="button" disabled class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 opacity-50">
                    Renew Lease
                </button>
            @endif

            @if($leaseLocked)
                <button
                    type="button"
                    data-deactivate-lease
                    class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                >
                    Deactivate Lease
                </button>
            @endif
        @else
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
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
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium">Property *</label>
            @if($lockProperty)
                <input type="hidden" name="property_id" value="{{ $lockedPropertyId }}">
                <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">
                    {{ $property->building_nick_name ?? $properties->first()?->building_nick_name }}
                    —
                    {{ $property->building_name ?? $properties->first()?->building_name }}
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
        <div>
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
    </div>

    @if($unit?->unit_name)
        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
            Unit name: <span class="font-medium text-slate-800">{{ $unit->unit_name }}</span>
            <span class="text-slate-500">— edit on the property page</span>
        </p>
    @endif
    @unless($unit?->unit_address)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            No unit address set yet. Add it on the property page before activating a lease.
        </p>
    @endunless
    @error('unit_address')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror

    <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Lease</h2>
            <p class="mt-1 text-xs text-slate-500">
                Active leases are read-only. Use Deactivate Lease to end them, then New Lease or Renew Lease.
            </p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
            <p class="font-medium text-slate-800">Rental ID</p>
            <p class="mt-1 font-mono text-slate-700">{{ $unit?->rentalIdLabel() ?? 'Not set yet' }}</p>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Lease start date</label>
                <input
                    type="date"
                    name="lease_start_date"
                    data-lease-start
                    value="{{ $leaseStart }}"
                    @readonly($fieldsReadonly)
                    class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm read-only:bg-slate-50"
                >
                @error('lease_start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Lease end date</label>
                <input
                    type="date"
                    name="lease_end_date"
                    data-lease-end
                    value="{{ $leaseEnd }}"
                    @readonly($fieldsReadonly)
                    class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm read-only:bg-slate-50"
                >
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
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <p class="font-medium text-slate-800">Deactivation date</p>
                <p class="mt-1 text-slate-700">{{ $leaseDeactivatedOn ?: '—' }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <p class="font-medium text-slate-800">Lease end reason</p>
                <p class="mt-1 text-slate-700">{{ $leaseEndReason?->label() ?: '—' }}</p>
            </div>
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

            @if($unit)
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

            @if($isEditing || ! $unit)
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
        @if($isEditing || ! $unit)
            <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
        @endif
        <a href="{{ $backUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">{{ $backLabel }}</a>
        @if($unit)
            @php
                $deletesProperty = $unit->deletingWouldRemoveProperty();
                $deleteConfirm = $deletesProperty
                    ? 'Delete this unit and the property? Related rental IDs will be kept with status Deleted Prop.'
                    : 'Delete this unit? Related rental IDs will be kept with status Deleted Prop.';
            @endphp
            <button
                type="submit"
                form="delete-unit"
                class="rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                onclick="return confirm({{ \Illuminate\Support\Js::from($deleteConfirm) }})"
            >
                Delete unit
            </button>
        @endif
    </div>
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
    const statusBadges = document.querySelectorAll('[data-rental-status]');
    const durationLabel = root.querySelector('[data-lease-duration]');
    const dropzone = root.querySelector('[data-lease-dropzone]');
    const fileInput = root.querySelector('[data-lease-file]');
    const filenameList = root.querySelector('[data-lease-filename-list]');
    const deactivateButton = root.querySelector('[data-deactivate-lease]');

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

    function refreshLeaseUi() {
        syncMonthToMonthFields();

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const m2m = !!monthToMonth?.checked;
        const leaseStart = parseDate(startInput?.value);
        const leaseEnd = parseDate(endInput?.value);
        const m2mStartDate = parseDate(m2mStart?.value);
        const locked = root.dataset.leaseLocked === '1';

        let leaseStatus = 'inactive';
        if (locked) {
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

    refreshLeaseUi();
})();
</script>
