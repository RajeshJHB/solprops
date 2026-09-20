<?php

namespace App\Actions;

use App\Enums\JournalKind;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\UnitLease;
use App\Support\AccountStatement;
use App\Support\AccountStatementAgeing;
use App\Support\AccountStatementLine;
use Illuminate\Support\Carbon;

class BuildAccountStatement
{
    public function __invoke(UnitLease $lease, string $startsOn, string $endsOn): AccountStatement
    {
        $lease->loadMissing([
            'tenant.people',
            'landlord',
            'landlordBankAccount.bank',
            'property',
            'unit',
            'manager',
        ]);

        $start = Carbon::parse($startsOn)->startOfDay();
        $end = Carbon::parse($endsOn)->startOfDay();
        $events = $this->ledgerEvents($lease);

        $running = 0.0;
        $openingBalance = 0.0;
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $lines = [];

        foreach ($events as $event) {
            $date = $event['date'];

            if ($date->gt($end)) {
                continue;
            }

            $signed = round($event['debit'] - $event['credit'], 2);
            $running = round($running + $signed, 2);

            if ($date->lt($start)) {
                $openingBalance = $running;

                continue;
            }

            $totalDebits = round($totalDebits + $event['debit'], 2);
            $totalCredits = round($totalCredits + $event['credit'], 2);
            $lines[] = new AccountStatementLine(
                date: $date,
                reference: $event['reference'],
                description: $event['description'],
                debit: $event['debit'],
                credit: $event['credit'],
                balance: $running,
            );
        }

        $closingBalance = $lines === []
            ? $openingBalance
            : $lines[array_key_last($lines)]->balance;

        $latest = Invoice::latestForLease($lease);

        return new AccountStatement(
            lease: $lease,
            startsOn: $start,
            endsOn: $end,
            issuedOn: now(),
            openingBalance: $openingBalance,
            closingBalance: $closingBalance,
            totalDebits: $totalDebits,
            totalCredits: $totalCredits,
            lines: $lines,
            ageing: $this->ageing($events, $end, $closingBalance),
            header: $this->header($lease),
            depositRequired: (float) ($latest?->deposit_required ?? 0),
            depositPaid: (float) ($latest?->deposit_paid ?? 0),
        );
    }

    /**
     * @return list<array{date: Carbon, reference: string, description: string, debit: float, credit: float}>
     */
    private function ledgerEvents(UnitLease $lease): array
    {
        $invoices = Invoice::query()
            ->where('unit_lease_id', $lease->id)
            ->with(['journalEntries.journalType'])
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        $events = [];

        foreach ($invoices as $invoice) {
            foreach ($invoice->journalEntries as $entry) {
                $events[] = $this->entryEvent($invoice, $entry);
            }

            $tax = $invoice->taxBreakdown()->addedToTotal();

            if ($tax > 0 && $invoice->invoice_date) {
                $events[] = [
                    'date' => $invoice->invoice_date->copy()->startOfDay(),
                    'invoice_id' => $invoice->id,
                    'sort' => 10_000,
                    'reference' => $this->invoiceReference($invoice),
                    'description' => $invoice->taxBreakdown()->lineLabel(),
                    'debit' => round($tax, 2),
                    'credit' => 0.0,
                ];
            }
        }

        usort($events, function (array $left, array $right): int {
            return [
                $left['date']->toDateString(),
                $left['invoice_id'],
                $left['sort'],
            ] <=> [
                $right['date']->toDateString(),
                $right['invoice_id'],
                $right['sort'],
            ];
        });

        return array_map(fn (array $event): array => [
            'date' => $event['date'],
            'reference' => $event['reference'],
            'description' => $event['description'],
            'debit' => $event['debit'],
            'credit' => $event['credit'],
        ], $events);
    }

    /**
     * @return array{date: Carbon, invoice_id: int, sort: int, reference: string, description: string, debit: float, credit: float}
     */
    private function entryEvent(Invoice $invoice, JournalEntry $entry): array
    {
        $date = ($entry->entry_date ?? $invoice->invoice_date)?->copy()->startOfDay()
            ?? now()->startOfDay();
        $debit = 0.0;
        $credit = 0.0;

        if ($entry->kind === JournalKind::Credit) {
            $credit = round((float) $entry->amount, 2);
        } elseif ($entry->kind !== JournalKind::Note) {
            $debit = round((float) $entry->amount, 2);
        }

        return [
            'date' => $date,
            'invoice_id' => $invoice->id,
            'sort' => $entry->sort_order,
            'reference' => $this->invoiceReference($invoice),
            'description' => $entry->descriptionLabel(),
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    /**
     * @param  list<array{date: Carbon, reference: string, description: string, debit: float, credit: float}>  $events
     */
    private function ageing(array $events, Carbon $asAt, float $closingBalance): AccountStatementAgeing
    {
        if ($closingBalance < 0) {
            return new AccountStatementAgeing(0.0, 0.0, 0.0, 0.0, round(abs($closingBalance), 2));
        }

        $openCharges = [];

        foreach ($events as $event) {
            if ($event['date']->gt($asAt)) {
                continue;
            }

            if ($event['debit'] > 0) {
                $openCharges[] = [
                    'date' => $event['date'],
                    'remaining' => $event['debit'],
                ];
            }

            $credit = $event['credit'];

            if ($credit <= 0) {
                continue;
            }

            foreach ($openCharges as $index => $charge) {
                if ($credit <= 0) {
                    break;
                }

                $applied = min($charge['remaining'], $credit);
                $openCharges[$index]['remaining'] = round($charge['remaining'] - $applied, 2);
                $credit = round($credit - $applied, 2);
            }

            $openCharges = array_values(array_filter(
                $openCharges,
                fn (array $charge): bool => $charge['remaining'] > 0.001,
            ));
        }

        $current = 0.0;
        $days30 = 0.0;
        $days60 = 0.0;
        $days90 = 0.0;

        foreach ($openCharges as $charge) {
            $days = (int) $charge['date']->diffInDays($asAt);
            $amount = $charge['remaining'];

            if ($days <= 30) {
                $current = round($current + $amount, 2);
            } elseif ($days <= 60) {
                $days30 = round($days30 + $amount, 2);
            } elseif ($days <= 90) {
                $days60 = round($days60 + $amount, 2);
            } else {
                $days90 = round($days90 + $amount, 2);
            }
        }

        return new AccountStatementAgeing($current, $days30, $days60, $days90, 0.0);
    }

    /**
     * @return array<string, mixed>
     */
    private function header(UnitLease $lease): array
    {
        $addressee = $lease->invoiceAddressee();
        $tenant = $lease->tenant;
        $landlord = $lease->landlord;
        $account = $lease->landlordBankAccount;
        $manager = $lease->manager;

        return [
            'issuer' => $manager?->name ?: 'SolProps',
            'on_behalf_of' => $landlord?->displayName(),
            'landlord_email' => $landlord?->email,
            'landlord_phone' => $landlord?->telephone,
            'landlord_postal' => $landlord?->postal_address,
            'landlord_physical' => $landlord?->physical_address,
            'landlord_vat' => $landlord?->vat_number ?: 'N/A',
            'tenant_name' => $addressee['name'],
            'tenant_person_name' => $addressee['person_name'],
            'tenant_email' => $tenant?->email,
            'tenant_phone' => $tenant?->primary_phone,
            'tenant_address' => $tenant?->other_address ?: $tenant?->work_address,
            'contacts' => $tenant?->people
                ->map(fn ($person): array => [
                    'name' => $person->displayName(),
                    'email' => $person->email,
                    'phone' => $person->phone,
                ])
                ->values()
                ->all() ?? [],
            'unit_name' => $lease->unitDisplayName(),
            'building_name' => $lease->propertyBuildingName(),
            'building_nick' => $lease->propertyNickName(),
            'address' => $lease->unitAddress() ?: $lease->property?->building_address,
            'deposit_ref' => $lease->depositRef(),
            'bank_name' => $account?->bank?->name,
            'account_name' => $account?->account_name,
            'account_number' => $account?->account_number,
            'branch_code' => $account?->bank?->branch_code,
        ];
    }

    private function invoiceReference(Invoice $invoice): string
    {
        return 'INV '.$invoice->number;
    }
}
