@extends('layouts.app')

@section('title', 'INVOICE '.$invoice->number)

@section('content')
@php
    $header = $invoice->header();
    $contacts = $header['contacts'] ?? [];
@endphp
<div class="print:hidden mb-4 flex flex-wrap items-center justify-between gap-3">
    @if(session('success'))
        <div class="rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    <div class="flex gap-3">
        <button type="button" onclick="window.print()" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Print invoice</button>
        <a href="{{ route('invoices.edit', $invoice) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Edit</a>
        <a href="{{ route('invoices.create', ['unit_lease_id' => $invoice->unit_lease_id]) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Create another</a>
    </div>
</div>

<article class="mx-auto max-w-3xl border border-slate-800 bg-white p-8 text-sm text-slate-900 print:max-w-none print:border-0 print:p-0">
    <div class="flex items-start justify-between gap-6">
        <div>
            <p class="text-lg font-bold">{{ $header['issuer'] ?? 'SolProps' }}</p>
            @if(!empty($header['on_behalf_of']))
                <p>on behalf of {{ $header['on_behalf_of'] }}</p>
            @endif
            @if(!empty($header['landlord_postal']))
                <p>{{ $header['landlord_postal'] }}</p>
            @endif
            @if(!empty($header['landlord_physical']))
                <p>{{ $header['landlord_physical'] }}</p>
            @endif
            @if(!empty($header['landlord_email']))
                <p>{{ $header['landlord_email'] }}</p>
            @endif
            <p>VAT No: {{ $header['landlord_vat'] ?? 'N/A' }}</p>
        </div>
        <div class="text-right">
            <p class="text-3xl font-bold tracking-wide">INVOICE</p>
            <p class="mt-2"><span class="font-semibold">INVOICE No.</span> {{ $invoice->number }}</p>
            <p><span class="font-semibold">INVOICE DATE</span> {{ $invoice->invoice_date?->format('d/m/Y') }}</p>
            <p><span class="font-semibold">FOR MONTH OF</span> {{ $invoice->monthLabel() }}</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-2 border border-slate-800">
        <div class="border-r border-slate-800 p-3">
            <p class="font-bold">TO:</p>
            <p class="font-semibold">{{ $header['tenant_name'] ?? $invoice->tenant_name }}</p>
            @foreach($contacts as $contact)
                <p>{{ $contact['name'] ?? '' }}</p>
                @if(!empty($contact['email']))
                    <p>{{ $contact['email'] }}</p>
                @endif
                @if(!empty($contact['phone']))
                    <p>Tel: {{ $contact['phone'] }}</p>
                @endif
            @endforeach
            @if(empty($contacts))
                @if(!empty($header['tenant_email']))
                    <p>{{ $header['tenant_email'] }}</p>
                @endif
                @if(!empty($header['tenant_phone']))
                    <p>Tel: {{ $header['tenant_phone'] }}</p>
                @endif
            @endif
        </div>
        <div class="p-3">
            <p class="font-bold">Property</p>
            <p>Unit No: {{ $header['unit_name'] ?? $invoice->unit_name }}</p>
            <p>Building: {{ $header['building_name'] ?? $invoice->property_name }}</p>
            @if(!empty($header['address']))
                <p>{{ $header['address'] }}</p>
            @endif
            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                <p>Deposit Paid<br><span class="text-base font-semibold">R {{ number_format((float) $invoice->deposit_paid, 2) }}</span></p>
                <p>Deposit Required<br><span class="text-base font-semibold">R {{ number_format((float) $invoice->deposit_required, 2) }}</span></p>
            </div>
        </div>
    </div>

    <table class="mt-6 w-full border-collapse border border-slate-800">
        <thead>
            <tr class="bg-slate-100">
                <th class="border border-slate-800 px-3 py-2 text-left">Date</th>
                <th class="border border-slate-800 px-3 py-2 text-left">Description</th>
                <th class="border border-slate-800 px-3 py-2 text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border border-slate-800 px-3 py-2"></td>
                <td class="border border-slate-800 px-3 py-2">Balance Brought Forward</td>
                <td class="border border-slate-800 px-3 py-2 text-right">R {{ number_format((float) $invoice->opening_balance, 2) }}</td>
            </tr>
            @foreach($invoice->journalEntries as $entry)
                <tr>
                    <td class="border border-slate-800 px-3 py-2">{{ $entry->entry_date?->format('d/m/Y') }}</td>
                    <td class="border border-slate-800 px-3 py-2">{{ $entry->descriptionLabel() }}</td>
                    <td class="border border-slate-800 px-3 py-2 text-right">
                        @if($entry->kind === \App\Enums\JournalKind::Credit)
                            -R {{ number_format((float) $entry->amount, 2) }}
                        @elseif($entry->kind === \App\Enums\JournalKind::Note)
                            —
                        @else
                            R {{ number_format((float) $entry->amount, 2) }}
                        @endif
                    </td>
                </tr>
            @endforeach
            <tr class="font-bold">
                <td class="border border-slate-800 px-3 py-2" colspan="2">Total Due</td>
                <td class="border border-slate-800 px-3 py-2 text-right">R {{ number_format((float) $invoice->amount, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="mt-4 border border-slate-800 p-3 text-xs">
        Amounts are due on the first of the month. Interest is charged on overdue accounts. Payments are credited against arrears first.
    </p>

    <table class="mt-4 w-full border-collapse border border-slate-800 text-sm">
        <tbody>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Bank</th>
                <td class="border border-slate-800 px-3 py-2">{{ $header['bank_name'] ?? '—' }}</td>
            </tr>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Acc Name</th>
                <td class="border border-slate-800 px-3 py-2">{{ $header['account_name'] ?? '—' }}</td>
            </tr>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Branch Code</th>
                <td class="border border-slate-800 px-3 py-2">{{ $header['branch_code'] ?? '—' }}</td>
            </tr>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Account No.</th>
                <td class="border border-slate-800 px-3 py-2">{{ $header['account_number'] ?? '—' }}</td>
            </tr>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Deposit Ref.</th>
                <td class="border border-slate-800 px-3 py-2">{{ $header['deposit_ref'] ?? $invoice->property_name }}</td>
            </tr>
            <tr>
                <th class="border border-slate-800 px-3 py-2 text-left font-semibold">Amount</th>
                <td class="border border-slate-800 px-3 py-2 font-bold">R {{ number_format((float) $invoice->amount, 2) }}</td>
            </tr>
        </tbody>
    </table>
</article>
@endsection
