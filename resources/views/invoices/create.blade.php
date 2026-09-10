@extends('layouts.app')

@section('title', $editingInvoice ? 'Edit invoice '.$editingInvoice->number : 'Create invoice')

@section('content')
@php
    $oldLines = old('lines', []);
    $oldUtilityLines = [];
    $oldJournalLines = [];

    foreach ($oldLines as $oldLine) {
        if (! is_array($oldLine)) {
            continue;
        }

        if (array_key_exists('utility_billing', $oldLine) || array_key_exists('previous_reading', $oldLine)) {
            $oldUtilityLines[] = $oldLine;
        } else {
            $oldJournalLines[] = $oldLine;
        }
    }

    $utilityProfile = $utilityProfile ?? null;
    $utilityProfiles = $utilityProfiles ?? collect();
    $utilityTypes = $utilityTypes ?? collect();
    $editingInvoice = $editingInvoice ?? null;
    $openingBalance = $openingBalance ?? 0;
    $seededUtilityLines = $seededUtilityLines ?? [];
    $seededJournalLines = $seededJournalLines ?? [];
    $previousReadingsBySlug = $previousReadingsBySlug ?? [];
    $maxUtilityLines = $utilityTypes->count();

    if ($oldUtilityLines !== []) {
        $utilityLines = array_values(array_slice($oldUtilityLines, 0, $maxUtilityLines));
    } elseif ($seededUtilityLines !== []) {
        $utilityLines = array_values(array_slice($seededUtilityLines, 0, $maxUtilityLines));

        if (! $editingInvoice) {
            $minimum = min(2, $maxUtilityLines);

            while (count($utilityLines) < $minimum) {
                $utilityLines[] = [];
            }
        }
    } else {
        $utilityLines = array_fill(0, min(2, $maxUtilityLines), []);
    }

    if ($oldJournalLines !== []) {
        $journalLines = $oldJournalLines;
    } elseif ($seededJournalLines !== []) {
        $journalLines = $seededJournalLines;
    } else {
        $journalLines = array_fill(0, 3, []);
    }
    $nextLineIndex = count($utilityLines) + count($journalLines);
@endphp
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $editingInvoice ? 'Edit invoice' : 'Create invoice' }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if($editingInvoice)
                    Update the saved values for this invoice, then save to replace it.
                @else
                    Enter utilities, debits, and credits for a lease ID, then save to generate the invoice.
                @endif
            </p>
        </div>
    </div>

    @if($leases->isEmpty() && $status === 'active')
        <p class="mt-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            No active lease IDs in this portfolio. Switch to inactive, or select a portfolio that includes lease IDs.
        </p>
    @endif

    <form method="GET" action="{{ route('invoices.create') }}" class="mt-6 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 md:grid-cols-3">
        <div>
            <p class="mb-1 text-sm font-medium">Rental status</p>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="active" @checked($status === 'active') onchange="this.form.submit()">
                    Active
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="inactive" @checked($status === 'inactive') onchange="this.form.submit()">
                    Inactive
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="all" @checked($status === 'all') onchange="this.form.submit()">
                    All
                </label>
            </div>
        </div>
        <div class="md:col-span-2">
            <label for="unit_lease_id" class="mb-1 block text-sm font-medium">Lease ID *</label>
            <select
                id="unit_lease_id"
                name="unit_lease_id"
                onchange="this.form.submit()"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
            >
                <option value="">— Select a lease ID —</option>
                @foreach($leases as $lease)
                    <option value="{{ $lease->id }}" @selected((int) $selectedLease?->id === (int) $lease->id)>
                        {{ $lease->invoiceLeaseOptionLabel() }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    @if($selectedLease)
        @php
            $defaultMonth = old(
                'invoice_month',
                $editingInvoice?->invoice_month?->format('Y-m')
                    ?? $lastInvoice?->invoice_month?->copy()?->addMonth()?->format('Y-m')
                    ?? now()->format('Y-m')
            );
            $defaultInvoiceDate = old(
                'invoice_date',
                $editingInvoice?->invoice_date?->toDateString() ?? now()->toDateString()
            );
        @endphp
        <form
            method="POST"
            action="{{ $editingInvoice ? route('invoices.update', $editingInvoice) : route('invoices.store') }}"
            class="mt-6 space-y-4"
            data-invoice-form
            data-opening="{{ $openingBalance }}"
            data-deposit-required="{{ $depositRequired }}"
            data-deposit-paid="{{ $depositPaid }}"
            data-next-index="{{ $nextLineIndex }}"
            data-max-utility-lines="{{ $maxUtilityLines }}"
            data-utility-profile-url="{{ route('invoices.utility-profile.update') }}"
        >
            @csrf
            @if($editingInvoice)
                @method('PUT')
            @endif
            <input type="hidden" name="unit_lease_id" value="{{ $selectedLease->id }}">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="grid gap-4 md:grid-cols-2 md:items-stretch">
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <label for="invoice_utility_profile_id" class="mb-1 block text-sm font-medium">Utility profile</label>
                    <select
                        id="invoice_utility_profile_id"
                        name="utility_profile_id"
                        data-invoice-utility-profile
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                    >
                        <option value="">— Select a profile —</option>
                        @foreach($utilityProfiles as $profileOption)
                            <option value="{{ $profileOption->id }}" @selected((string) $utilityProfile?->id === (string) $profileOption->id)>
                                {{ $profileOption->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">
                        This stays selected for this lease ID. Changing it resets each utility to None so you can pick from the new profile.
                    </p>
                    @error('utility_profile_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    @php
                        $landlord = $selectedLease->landlord;
                    @endphp
                    <p class="mb-2 text-sm font-medium">Landlord</p>
                    @if($landlord)
                        <p class="font-semibold text-slate-900">{{ $landlord->displayName() }}</p>
                        <p class="text-sm text-slate-600">
                            {{ $landlord->unique_code }}
                            @if($landlord->company_name)
                                · {{ $landlord->company_name }}
                            @endif
                        </p>
                        <dl class="mt-3 grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Charge Tax</dt>
                                <dd class="mt-0.5">{{ $landlord->charge_tax ? 'Yes' : 'No' }}</dd>
                            </div>
                            @if($landlord->charge_tax)
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tax Number</dt>
                                    <dd class="mt-0.5">{{ $landlord->vat_number ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Type of Tax</dt>
                                    <dd class="mt-0.5">{{ $landlord->tax_type ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tax percentage</dt>
                                    <dd class="mt-0.5">{{ $landlord->tax_percentage !== null ? $landlord->tax_percentage.'%' : '—' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Amounts</dt>
                                    <dd class="mt-0.5">{{ $landlord->tax_inclusion?->label() ?: '—' }}</dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-slate-500">No landlord on this lease ID.</p>
                    @endif
                </div>
            </div>

            <div class="grid gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm md:grid-cols-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last inv date</p>
                    <p class="mt-1 font-medium">{{ $lastInvoice?->invoice_date?->format('d-m-Y') ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last inv number</p>
                    <p class="mt-1 font-medium">{{ $lastInvoice?->number ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last inv balance</p>
                    <p class="mt-1 font-medium" data-opening-label>{{ number_format((float) $openingBalance, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</p>
                    <p class="mt-1 inline-flex rounded px-2 py-0.5 text-xs font-semibold text-white {{ $editingInvoice ? 'bg-amber-600' : 'bg-red-600' }}">
                        {{ $editingInvoice ? 'Editing' : 'Not saved' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Current tenant</p>
                    <p class="mt-1 font-medium">{{ $selectedLease->tenant?->displayName() ?: 'Vacant' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Property</p>
                    <p class="mt-1 font-medium">{{ $selectedLease->propertyNickName() }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deposit reqd</p>
                    <p class="mt-1 font-medium" data-deposit-required-label>{{ number_format($depositRequired, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deposit paid</p>
                    <p class="mt-1 font-medium" data-deposit-paid-label>{{ number_format($depositPaid, 2) }}</p>
                </div>
            </div>

            <div class="grid gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 md:grid-cols-6">
                <div>
                    <label for="invoice_date" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice date *</label>
                    <input id="invoice_date" type="date" name="invoice_date" value="{{ $defaultInvoiceDate }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="invoice_month" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice month *</label>
                    <input id="invoice_month" type="month" name="invoice_month" value="{{ $defaultMonth }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice number</p>
                    <p class="rounded-lg px-3 py-2 text-sm font-semibold {{ $editingInvoice ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-800' }}">
                        {{ $editingInvoice?->number ?? 'Temp' }}
                    </p>
                </div>
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Invoice total</p>
                    <p class="rounded-lg bg-red-100 px-3 py-2 text-sm font-semibold text-red-800" data-invoice-total>{{ number_format((float) ($editingInvoice?->amount ?? $openingBalance), 2) }}</p>
                </div>
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Calculated util</p>
                    <p class="rounded-lg bg-emerald-100 px-3 py-2 text-sm font-medium" data-calculated-util>0.00</p>
                </div>
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Charged util</p>
                    <p class="rounded-lg bg-emerald-100 px-3 py-2 text-sm font-medium" data-charged-util>0.00</p>
                </div>
            </div>

            <p data-utility-empty @class(['hidden' => ! $utilityTypes->isEmpty(), 'rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900'])>
                <span data-utility-empty-text>
                    @if(! $utilityProfile)
                        Assign a utility profile on this lease ID to bill utilities.
                    @else
                        This profile has no utilities configured yet.
                    @endif
                </span>
            </p>

            <div class="overflow-x-auto rounded-lg border border-amber-200">
                <table class="min-w-full text-sm">
                    <thead class="bg-amber-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-2 py-2">Date</th>
                            <th class="px-2 py-2">Utility</th>
                            <th class="px-2 py-2">Billing</th>
                            <th class="px-2 py-2">Prev reading</th>
                            <th class="px-2 py-2">Curr reading</th>
                            <th class="px-2 py-2">Usage</th>
                            <th class="px-2 py-2">Calculated</th>
                            <th class="px-2 py-2">Charged (debit)</th>
                        </tr>
                    </thead>
                    <tbody data-utility-rows class="divide-y divide-amber-100 bg-amber-50/70">
                        @foreach($utilityLines as $i => $line)
                            @include('invoices.partials.utility-row', ['index' => $i, 'line' => $line, 'utilityTypes' => $utilityTypes])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-4">
                <button type="button" data-add-utility class="text-sm font-medium text-slate-600 hover:underline">Add utility line</button>
                <button type="button" data-remove-utility class="text-sm font-medium text-red-600 hover:underline">Remove last utility line</button>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-300">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-200 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-2 py-2">Date</th>
                            <th class="px-2 py-2">Debit / Credit</th>
                            <th class="px-2 py-2">Type</th>
                            <th class="px-2 py-2">Amount</th>
                            <th class="px-2 py-2">Note</th>
                        </tr>
                    </thead>
                    <tbody data-journal-rows class="divide-y divide-slate-200 bg-slate-100/80">
                        @foreach($journalLines as $i => $line)
                            @include('invoices.partials.journal-row', [
                                'index' => count($utilityLines) + $i,
                                'line' => $line,
                                'debitTypes' => $debitTypes,
                                'creditTypes' => $creditTypes,
                            ])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-4">
                <button type="button" data-add-journal class="text-sm font-medium text-slate-600 hover:underline">Add debit / credit / note line</button>
                <button type="button" data-remove-journal class="text-sm font-medium text-red-600 hover:underline">Remove last debit / credit line</button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-3">
                    <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save invoice</button>
                    <a href="{{ route('invoices.create', ['unit_lease_id' => $selectedLease->id, 'status' => $status]) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
                </div>
                @if($previousInvoices)
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="old_invoice" class="mb-1 block text-xs font-medium text-slate-600">Pick old invoice</label>
                            <select
                                id="old_invoice"
                                data-old-invoice
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                            >
                                <option value="">Invoice number</option>
                                @foreach($previousInvoices as $previous)
                                    <option
                                        value="{{ $previous->id }}"
                                        data-view-url="{{ route('invoices.show', $previous) }}"
                                        data-edit-url="{{ route('invoices.edit', $previous) }}"
                                        @selected((int) $editingInvoice?->id === (int) $previous->id)
                                    >
                                        {{ $previous->number }} · {{ $previous->invoice_date?->format('d-m-Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" data-view-old-invoice class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            View
                        </button>
                        <button type="button" data-edit-old-invoice class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Edit
                        </button>
                    </div>
                @endif
            </div>
        </form>

        <template data-utility-template>
            @include('invoices.partials.utility-row', ['index' => '__INDEX__', 'line' => [], 'utilityTypes' => $utilityTypes])
        </template>
        <template data-journal-template>
            @include('invoices.partials.journal-row', [
                'index' => '__INDEX__',
                'line' => [],
                'debitTypes' => $debitTypes,
                'creditTypes' => $creditTypes,
            ])
        </template>
        <script type="application/json" data-debit-types>@json($debitTypes->map(fn ($type) => ['id' => $type->id, 'name' => $type->name, 'slug' => $type->slug])->values())</script>
        <script type="application/json" data-credit-types>@json($creditTypes->map(fn ($type) => ['id' => $type->id, 'name' => $type->name, 'slug' => $type->slug])->values())</script>
        <script type="application/json" data-utility-profiles>@json($utilityProfilesPayload)</script>
        <script type="application/json" data-utility-tariffs>@json($utilityTypes->map->tariffPayload()->values())</script>
        <script type="application/json" data-previous-readings>@json($previousReadingsBySlug)</script>
    @endif
</div>
@endsection
