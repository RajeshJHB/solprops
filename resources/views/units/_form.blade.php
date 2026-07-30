@php
    $unit = $unit ?? null;
    $lockProperty = $lockProperty ?? false;
    $lockedPropertyId = old('property_id', $unit?->property_id ?? $selectedPropertyId ?? null);
    $monthToMonth = filter_var(old('month_to_month', $unit?->month_to_month), FILTER_VALIDATE_BOOLEAN);
    $leaseDeactivated = filter_var(old('lease_deactivated', $unit?->lease_deactivated), FILTER_VALIDATE_BOOLEAN);
    $leaseStart = old('lease_start_date', optional($unit?->lease_start_date)->format('Y-m-d'));
    $leaseEnd = old('lease_end_date', optional($unit?->lease_end_date)->format('Y-m-d'));
    $leaseDeactivatedOn = old('lease_deactivated_on', optional($unit?->lease_deactivated_on)->format('Y-m-d'));
    if ($leaseDeactivated) {
        $monthToMonth = false;
    }
    $leaseStatus = \App\Models\Unit::leaseStatus($monthToMonth, $leaseStart, $leaseEnd, leaseDeactivated: $leaseDeactivated);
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
    $backUrl = $backUrl ?? ($property ? route('property-details.show', $property) : route('property-details.index'));
    $backLabel = $backLabel ?? 'Back';
@endphp
<div class="space-y-4" data-unit-lease-form>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
        <a href="{{ $backUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">{{ $backLabel }}</a>
    </div>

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
                <select name="property_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
            <select name="landlord_id" id="landlord_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select…</option>
                @foreach($landlords as $landlord)
                    <option value="{{ $landlord->id }}" @selected(old('landlord_id', $unit?->landlord_id) == $landlord->id)>
                        {{ $landlord->unique_code }} — {{ $landlord->displayName() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Landlord bank account</label>
            <select name="landlord_bank_account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">—</option>
                @foreach($landlords as $landlord)
                    @foreach($landlord->bankAccounts as $account)
                        <option value="{{ $account->id }}" @selected(old('landlord_bank_account_id', $unit?->landlord_bank_account_id) == $account->id)>
                            {{ $landlord->unique_code }} · {{ $account->label() }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Tenant</label>
            <select name="tenant_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Vacant</option>
                @foreach($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected(old('tenant_id', $unit?->tenant_id) == $tenant->id)>
                        {{ $tenant->displayName() }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if($unit?->unit_name || $unit?->unit_address)
        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
            @if($unit?->unit_name)
                Unit name: <span class="font-medium text-slate-800">{{ $unit->unit_name }}</span>
            @endif
            @if($unit?->unit_name && $unit?->unit_address)
                <span class="text-slate-400">·</span>
            @endif
            @if($unit?->unit_address)
                Address: <span class="font-medium text-slate-800">{{ $unit->unit_address }}</span>
            @endif
            <span class="text-slate-500">— edit on the property page</span>
        </p>
    @else
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            No unit address set yet. Add it on the property page before activating a lease.
        </p>
    @endif
    @error('unit_address')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror

    <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Lease</h2>
            <p class="mt-1 text-xs text-slate-500">
                Dates, status, and documents for this unit. Rental active is calculated automatically and cannot be changed manually.
            </p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
            <p class="font-medium text-slate-800">Rental ID</p>
            <p class="mt-1 font-mono text-slate-700">{{ $unit?->rentalIdLabel() ?? 'Not set yet' }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Assigned automatically when a lease becomes active. Cleared on deactivation; a new number is issued if the lease is reactivated.
            </p>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Start</label>
                <input
                    type="date"
                    name="lease_start_date"
                    data-lease-start
                    value="{{ $leaseStart }}"
                    class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
                >
                @error('lease_start_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">End</label>
                <input
                    type="date"
                    name="lease_end_date"
                    data-lease-end
                    value="{{ $leaseEnd }}"
                    class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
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
            <label class="inline-flex items-center gap-2 pb-1.5 text-sm">
                <input type="checkbox" name="month_to_month" value="1" data-month-to-month @checked($monthToMonth)>
                Month to month
            </label>

            <div>
                <label class="mb-1 block text-sm font-medium">Deactivation date</label>
                <input
                    type="date"
                    name="lease_deactivated_on"
                    data-lease-deactivated-on
                    value="{{ $leaseDeactivatedOn }}"
                    class="w-36 rounded-lg border border-slate-300 px-2 py-1.5 text-sm"
                >
                @error('lease_deactivated_on')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="pb-0.5">
                <input type="hidden" name="lease_deactivated" value="0">
                <input type="checkbox" name="lease_deactivated" value="1" class="sr-only" data-lease-deactivated @checked($leaseDeactivated)>
                <button
                    type="button"
                    data-deactivate-lease
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                >
                    {{ $leaseDeactivated ? 'Clear deactivation' : 'Deactivate lease' }}
                </button>
            </div>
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
            <p class="mt-1 text-xs text-slate-500">
                Active when today is within the lease dates, or when month to month is selected. Deactivating a lease clears month to month and forces Inactive regardless of dates.
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Lease documents</label>
            <p class="mb-2 text-xs text-slate-500">PDF, JPG, PNG, DOC/DOCX up to 10 MB each. New files are saved when you click Save.</p>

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
                                <button
                                    type="submit"
                                    form="remove-lease-document-{{ $document->id }}"
                                    class="text-red-600 hover:underline"
                                    onclick="return confirm('Remove this lease document?')"
                                >
                                    Remove
                                </button>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No lease documents yet.</li>
                    @endforelse
                </ul>
            @endif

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
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
        <a href="{{ $backUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">{{ $backLabel }}</a>
        @if($unit)
            <button
                type="submit"
                form="delete-unit"
                class="rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                onclick="return confirm('Delete this unit?')"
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
    const leaseDeactivated = root.querySelector('[data-lease-deactivated]');
    const leaseDeactivatedOn = root.querySelector('[data-lease-deactivated-on]');
    const deactivateButton = root.querySelector('[data-deactivate-lease]');
    const status = root.querySelector('[data-rental-status]');
    const durationLabel = root.querySelector('[data-lease-duration]');
    const dropzone = root.querySelector('[data-lease-dropzone]');
    const fileInput = root.querySelector('[data-lease-file]');
    const filenameList = root.querySelector('[data-lease-filename-list]');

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

    function setDeactivated(active) {
        if (leaseDeactivated) {
            leaseDeactivated.checked = active;
        }

        if (active && monthToMonth) {
            monthToMonth.checked = false;
        }

        if (active && leaseDeactivatedOn && !leaseDeactivatedOn.value) {
            leaseDeactivatedOn.value = todayIso();
        }

        if (!active && leaseDeactivatedOn) {
            leaseDeactivatedOn.value = '';
        }

        if (deactivateButton) {
            deactivateButton.textContent = active ? 'Clear deactivation' : 'Deactivate lease';
        }
    }

    function refreshLeaseUi() {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const start = parseDate(startInput?.value);
        const end = parseDate(endInput?.value);
        const deactivated = !!leaseDeactivated?.checked;

        let leaseStatus = 'inactive';
        if (deactivated) {
            leaseStatus = 'inactive';
        } else if (monthToMonth?.checked) {
            leaseStatus = 'active';
        } else if (start && end) {
            if (today < start) {
                leaseStatus = 'upcoming';
            } else if (today > end) {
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

        if (status) {
            status.textContent = labels[leaseStatus];
            status.dataset.status = leaseStatus;
            status.className = 'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ' + classes[leaseStatus];
        }

        if (durationLabel) {
            durationLabel.textContent = formatDuration(start, end);
        }
    }

    deactivateButton?.addEventListener('click', () => {
        setDeactivated(!leaseDeactivated?.checked);
        refreshLeaseUi();
    });

    monthToMonth?.addEventListener('change', () => {
        if (monthToMonth.checked) {
            setDeactivated(false);
        }
        refreshLeaseUi();
    });

    [startInput, endInput, leaseDeactivatedOn].forEach((el) => {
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
