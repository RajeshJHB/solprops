@extends('layouts.app')

@section('title', 'INVOICE '.$invoice->number)

@section('content')
@php
    $header = $invoice->header();
    $contacts = $header['contacts'] ?? [];
    $tenantName = $header['tenant_name'] ?? $invoice->tenant_name;
    $tenantPersonName = $header['tenant_person_name'] ?? null;
    $tenant = $invoice->unitLease?->tenant;
    $tenantAddress = $header['tenant_address'] ?? $tenant?->other_address ?? $tenant?->work_address;
    $tenantEmail = $header['tenant_email'] ?? collect($contacts)->pluck('email')->first(fn ($email) => filled($email));
    $tenantPhone = $header['tenant_phone'] ?? collect($contacts)->pluck('phone')->first(fn ($phone) => filled($phone));
    $money = static fn (mixed $value): string => 'R '.number_format((float) $value, 2, '.', '');
    $tax = $invoice->taxBreakdown();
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

<article class="invoice-sheet mx-auto flex w-[6.8in] max-w-full flex-col bg-white px-5 py-5 text-[13px] leading-snug text-black print:h-auto print:min-h-0 print:w-[6.8in] print:px-0 print:py-0">
    <div class="flex items-start justify-between gap-8">
        <div>
            <p class="text-xl font-bold">{{ $header['issuer'] ?? 'SolProps' }}</p>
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
                <p>email: {{ $header['landlord_email'] }}</p>
            @endif
            <p>Vat No: {{ $header['landlord_vat'] ?? 'N/A' }}</p>
        </div>
        <div>
            <p class="text-right text-4xl font-bold tracking-wide">INVOICE</p>
            <table class="ml-auto mt-2">
                <tr>
                    <td class="pr-6 text-left font-bold italic">INVOICE No.</td>
                    <td class="text-right">{{ $invoice->number }}</td>
                </tr>
                <tr>
                    <td class="pr-6 text-left font-bold italic">INVOICE DATE</td>
                    <td class="text-right">{{ $invoice->invoice_date?->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td class="pr-6 text-left font-bold italic">FOR MONTH OF</td>
                    <td class="text-right">{{ $invoice->monthLabel() }}</td>
                </tr>
            </table>
        </div>
    </div>

    <table class="mt-5 w-full table-fixed border-collapse border border-black border-b-0">
        <colgroup>
            <col class="w-1/2">
            <col class="w-1/2">
        </colgroup>
        <tbody>
            <tr>
                <td class="align-top border-r border-black px-3 py-2">
                    <p class="font-bold">TO:</p>
                    <p class="font-bold">{{ $tenantName }}</p>
                    @if(filled($tenantPersonName) && $tenantPersonName !== $tenantName)
                        <p>{{ $tenantPersonName }}</p>
                    @endif
                    @foreach($contacts as $contact)
                        @if(!empty($contact['name']) && $contact['name'] !== $tenantName && $contact['name'] !== $tenantPersonName)
                            <p>{{ $contact['name'] }}</p>
                        @endif
                    @endforeach
                    @if(filled($tenantAddress))
                        <p>{{ $tenantAddress }}</p>
                    @endif
                    @if(filled($tenantEmail))
                        <p>{{ $tenantEmail }}</p>
                    @endif
                    @if(filled($tenantPhone))
                        <p>Tel: {{ $tenantPhone }}</p>
                    @endif
                </td>
                <td class="align-top px-3 py-2">
                    <p class="font-bold">Property</p>
                    <p>Property Name: {{ $header['unit_name'] ?? $invoice->unit_name }}</p>
                    @if(!empty($header['building_name'] ?? $invoice->property_name))
                        <p>{{ $header['building_name'] ?? $invoice->property_name }}</p>
                    @endif
                    @if(!empty($header['address']))
                        <p>{{ $header['address'] }}</p>
                    @endif
                    <div class="mt-4 grid grid-cols-[1fr_auto] gap-x-6 gap-y-1">
                        <p>Deposit Paid</p>
                        <p class="text-right">{{ $money($invoice->deposit_paid) }}</p>
                        <p>Deposit Required</p>
                        <p class="text-right">{{ $money($invoice->deposit_required) }}</p>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="invoice-billing w-full table-fixed border-collapse border border-t-0 border-black">
        <colgroup>
            <col class="w-[18%]">
            <col>
            <col class="w-[22%]">
        </colgroup>
        <thead>
            <tr>
                <th class="border-t border-b border-r border-black px-2 py-1 text-left font-bold">Date</th>
                <th class="border-t border-b border-r border-black px-2 py-1 text-left font-bold">Description</th>
                <th class="border-t border-b border-black px-2 py-1 text-right font-bold">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border-r border-black px-2 py-1"></td>
                <td class="border-r border-black px-2 py-1">Balance Brought Forward</td>
                <td class="px-2 py-1 text-right">{{ $money($invoice->opening_balance) }}</td>
            </tr>
            @foreach($invoice->journalEntries as $entry)
                <tr>
                    <td class="border-r border-black px-2 py-1">{{ $entry->entry_date?->format('d/m/Y') }}</td>
                    <td class="border-r border-black px-2 py-1">{{ $entry->descriptionLabel() }}</td>
                    <td class="px-2 py-1 text-right">
                        @if($entry->kind === \App\Enums\JournalKind::Credit)
                            -{{ $money($entry->amount) }}
                        @elseif($entry->kind === \App\Enums\JournalKind::Note)
                            —
                        @else
                            {{ $money($entry->amount) }}
                        @endif
                    </td>
                </tr>
            @endforeach
            <tr>
                <td class="invoice-fill border-r border-black"></td>
                <td class="invoice-fill border-r border-black"></td>
                <td class="invoice-fill"></td>
            </tr>
            @if($tax->charged)
                <tr>
                    <td class="border-t border-r border-black px-2 py-1"></td>
                    <td class="border-t border-r border-black px-2 py-1">Subtotal</td>
                    <td class="border-t border-black px-2 py-1 text-right">{{ $money($tax->subtotal((float) $invoice->amount)) }}</td>
                </tr>
                <tr>
                    <td class="border-r border-black px-2 py-1"></td>
                    <td class="border-r border-black px-2 py-1">{{ $tax->lineLabel() }}</td>
                    <td class="px-2 py-1 text-right">{{ $money($tax->taxAmount) }}</td>
                </tr>
            @endif
            <tr class="font-bold">
                <td class="border-y border-r border-black px-2 py-1 text-center" colspan="2">Total Due</td>
                <td class="border-y border-black px-2 py-1 text-right">{{ $money($invoice->amount) }}</td>
            </tr>
            <tr>
                <td class="border-r border-black px-2 py-1 text-center text-xs font-normal" colspan="2">
                    All amounts are due and payable on the first day of each month. Interest will be charged on overdue accounts. Payments will be credited against arrears if any.
                </td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="mt-3 border border-black px-3 py-1.5 text-xs leading-tight">
        <p class="text-center font-bold underline">
            Banking Details
            @if(!empty($header['bank_name']))
                — {{ $header['bank_name'] }}
            @endif
        </p>
        <div class="mt-1 grid grid-cols-3 items-baseline gap-x-4">
            <p><span class="font-semibold">Acc Name:</span> {{ $header['account_name'] ?? '—' }}</p>
            <p class="text-center font-bold">Account No: {{ $header['account_number'] ?? '—' }}</p>
            <p class="text-right"><span class="font-semibold">Branch Code:</span> {{ $header['branch_code'] ?? '—' }}</p>
        </div>
        <div class="grid grid-cols-3 items-baseline gap-x-4">
            <p><span class="font-semibold">Deposit Ref:</span> {{ $header['deposit_ref'] ?? $invoice->property_name }}</p>
            <p class="text-center font-bold">Amount: {{ $money($invoice->amount) }}</p>
            <p></p>
        </div>
    </div>
</article>
@endsection
