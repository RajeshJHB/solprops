@extends('layouts.app')

@section('title', 'Statement of account')

@section('content')
@php
    $header = $statement->header;
    $contacts = $header['contacts'] ?? [];
    $tenantName = $header['tenant_name'] ?? $statement->lease->invoiceAddressee()['name'];
    $tenantPersonName = $header['tenant_person_name'] ?? null;
    $tenantAddress = $header['tenant_address'] ?? null;
    $tenantEmail = $header['tenant_email'] ?? collect($contacts)->pluck('email')->first(fn ($email) => filled($email));
    $tenantPhone = $header['tenant_phone'] ?? collect($contacts)->pluck('phone')->first(fn ($phone) => filled($phone));
    $money = static fn (mixed $value): string => 'R '.number_format((float) $value, 2, '.', '');
    $ageing = $statement->ageing;
@endphp
<div class="print:hidden mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-3">
        <button type="button" onclick="window.print()" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Print statement</button>
        <a
            href="{{ route('statements.create', ['unit_lease_id' => $statement->lease->id, 'status' => $status, 'start_date' => $statement->startsOn->toDateString(), 'end_date' => $statement->endsOn->toDateString()]) }}"
            class="rounded-lg px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
        >Change lease or dates</a>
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
            <p class="text-right text-3xl font-bold tracking-wide">STATEMENT</p>
            <p class="text-right text-sm font-semibold">OF ACCOUNT</p>
            <table class="ml-auto mt-2">
                <tr>
                    <td class="pr-6 text-left font-bold italic">STATEMENT DATE</td>
                    <td class="text-right">{{ $statement->issuedOn->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td class="pr-6 text-left font-bold italic">PERIOD</td>
                    <td class="text-right">{{ $statement->periodLabel() }}</td>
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
                    <p>Property Name: {{ $header['unit_name'] ?? $statement->lease->unitDisplayName() }}</p>
                    @if(!empty($header['building_name']))
                        <p>{{ $header['building_name'] }}</p>
                    @endif
                    @if(!empty($header['address']))
                        <p>{{ $header['address'] }}</p>
                    @endif
                    <div class="mt-4 grid grid-cols-[1fr_auto] gap-x-6 gap-y-1">
                        <p>Deposit Paid</p>
                        <p class="text-right">{{ $money($statement->depositPaid) }}</p>
                        <p>Deposit Required</p>
                        <p class="text-right">{{ $money($statement->depositRequired) }}</p>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="w-full table-fixed border-collapse border border-t-0 border-black">
        <colgroup>
            <col class="w-[16%]">
            <col class="w-[12%]">
            <col>
            <col class="w-[14%]">
            <col class="w-[14%]">
            <col class="w-[15%]">
        </colgroup>
        <thead>
            <tr>
                <th class="border-t border-b border-r border-black px-2 py-1 text-left font-bold">Date</th>
                <th class="border-t border-b border-r border-black px-2 py-1 text-left font-bold">Ref</th>
                <th class="border-t border-b border-r border-black px-2 py-1 text-left font-bold">Description</th>
                <th class="border-t border-b border-r border-black px-2 py-1 text-right font-bold">Debit</th>
                <th class="border-t border-b border-r border-black px-2 py-1 text-right font-bold">Credit</th>
                <th class="border-t border-b border-black px-2 py-1 text-right font-bold">Balance</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border-r border-black px-2 py-1">{{ $statement->startsOn->format('d/m/Y') }}</td>
                <td class="border-r border-black px-2 py-1"></td>
                <td class="border-r border-black px-2 py-1">Balance brought forward</td>
                <td class="border-r border-black px-2 py-1 text-right"></td>
                <td class="border-r border-black px-2 py-1 text-right"></td>
                <td class="px-2 py-1 text-right">{{ $money($statement->openingBalance) }}</td>
            </tr>
            @forelse($statement->lines as $line)
                <tr>
                    <td class="border-r border-black px-2 py-1">{{ $line->date->format('d/m/Y') }}</td>
                    <td class="border-r border-black px-2 py-1">{{ $line->reference }}</td>
                    <td class="border-r border-black px-2 py-1">{{ $line->description }}</td>
                    <td class="border-r border-black px-2 py-1 text-right">{{ $line->debit > 0 ? $money($line->debit) : '' }}</td>
                    <td class="border-r border-black px-2 py-1 text-right">{{ $line->credit > 0 ? $money($line->credit) : '' }}</td>
                    <td class="px-2 py-1 text-right">{{ $money($line->balance) }}</td>
                </tr>
            @empty
                <tr>
                    <td class="border-r border-black px-2 py-2 text-center text-xs" colspan="6">No transactions in this period.</td>
                </tr>
            @endforelse
            <tr>
                <td class="border-t border-r border-black px-2 py-1" colspan="3"></td>
                <td class="border-t border-r border-black px-2 py-1 text-right font-semibold">{{ $money($statement->totalDebits) }}</td>
                <td class="border-t border-r border-black px-2 py-1 text-right font-semibold">{{ $money($statement->totalCredits) }}</td>
                <td class="border-t border-black px-2 py-1"></td>
            </tr>
            <tr class="font-bold">
                <td class="border-y border-r border-black px-2 py-1 text-center" colspan="5">
                    {{ $statement->closingBalance < 0 ? 'Credit balance' : 'Amount due' }}
                </td>
                <td class="border-y border-black px-2 py-1 text-right">{{ $money($statement->closingBalance) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="mt-3 w-full table-fixed border-collapse border border-black text-xs">
        <thead>
            <tr>
                <th class="border-b border-r border-black px-2 py-1 text-left font-bold" colspan="5">Ageing analysis as at {{ $statement->endsOn->format('d/m/Y') }}</th>
            </tr>
            <tr>
                <th class="border-r border-black px-2 py-1 text-center font-semibold">Current</th>
                <th class="border-r border-black px-2 py-1 text-center font-semibold">30 days</th>
                <th class="border-r border-black px-2 py-1 text-center font-semibold">60 days</th>
                <th class="border-r border-black px-2 py-1 text-center font-semibold">90+ days</th>
                <th class="px-2 py-1 text-center font-semibold">Total due</th>
            </tr>
        </thead>
        <tbody>
            @if($ageing->isInCredit())
                <tr>
                    <td class="border-t border-black px-2 py-1 text-center" colspan="5">
                        Account in credit {{ $money($ageing->inCredit) }}
                    </td>
                </tr>
            @else
                <tr>
                    <td class="border-t border-r border-black px-2 py-1 text-center">{{ $money($ageing->current) }}</td>
                    <td class="border-t border-r border-black px-2 py-1 text-center">{{ $money($ageing->days30) }}</td>
                    <td class="border-t border-r border-black px-2 py-1 text-center">{{ $money($ageing->days60) }}</td>
                    <td class="border-t border-r border-black px-2 py-1 text-center">{{ $money($ageing->days90) }}</td>
                    <td class="border-t border-black px-2 py-1 text-center font-bold">{{ $money($ageing->totalDue()) }}</td>
                </tr>
            @endif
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
            <p><span class="font-semibold">Deposit Ref:</span> {{ $header['deposit_ref'] ?? $statement->lease->propertyNickName() }}</p>
            <p class="text-center font-bold">Amount: {{ $money(max($statement->closingBalance, 0)) }}</p>
            <p></p>
        </div>
    </div>

    <p class="mt-3 text-center text-[11px] leading-tight">
        This statement reflects charges and payments posted for the period shown.
        All amounts are due and payable on the first day of each month. Interest may be charged on overdue accounts.
        Please quote the deposit reference when making payment.
    </p>
</article>
@endsection
