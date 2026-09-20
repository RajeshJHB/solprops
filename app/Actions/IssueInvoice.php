<?php

namespace App\Actions;

use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\JournalType;
use App\Models\PropertyManager;
use App\Models\UnitLease;
use App\Models\User;
use App\Support\DefaultJournalTypes;
use App\Support\InvoiceTax;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class IssueInvoice
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(UnitLease $lease, array $attributes, ?User $user = null, ?Invoice $existing = null): Invoice
    {
        $workspace = $lease->propertyManager()->firstOrFail();
        DefaultJournalTypes::ensureFor($workspace);
        $lease->loadMissing([
            'tenant.people',
            'landlord.bankAccounts.bank',
            'landlordBankAccount.bank',
            'property',
            'unit',
            'manager',
        ]);

        return DB::transaction(function () use ($lease, $workspace, $attributes, $user, $existing): Invoice {
            if (array_key_exists('utility_profile_id', $attributes)) {
                $profileId = filled($attributes['utility_profile_id'] ?? null)
                    ? (int) $attributes['utility_profile_id']
                    : null;

                if ($existing === null) {
                    $lease->assignUtilityProfile($profileId);
                } else {
                    $lease->utility_profile_id = $profileId;
                }
            }

            if ($existing) {
                $existing->journalEntries()->delete();
            }

            $lines = $this->normalizedLines(
                $lease,
                $workspace,
                $attributes['lines'] ?? [],
                $attributes['invoice_date'] ?? null,
            );

            PropertyManager::query()
                ->whereKey($workspace->id)
                ->lockForUpdate()
                ->firstOrFail();

            $openingBalance = $this->openingBalance($lease, $attributes, $existing);
            $month = Carbon::parse((string) $attributes['invoice_month'].'-01')->startOfMonth();
            $totals = $this->totals(
                $lease,
                $openingBalance,
                $lines,
                (bool) ($attributes['skip_tax'] ?? false),
            );

            $values = [
                'invoice_date' => $attributes['invoice_date'],
                'invoice_month' => $month->toDateString(),
                'due_date' => $attributes['due_date'] ?? null,
                'period_start' => $month->toDateString(),
                'period_end' => $month->copy()->endOfMonth()->toDateString(),
                'amount' => $totals['amount'],
                'opening_balance' => $openingBalance,
                'deposit_required' => $totals['deposit_required'],
                'deposit_paid' => $totals['deposit_paid'],
                'calculated_util' => $totals['calculated_util'],
                'charged_util' => $totals['charged_util'],
                'description' => $attributes['description'] ?? null,
                'rental_id' => $lease->rental_id,
                'tenant_name' => $lease->invoiceAddressee()['name'],
                'landlord_name' => $lease->landlord?->displayName(),
                'property_name' => $lease->propertyNickName(),
                'unit_name' => $lease->unitDisplayName(),
                'header_snapshot' => $this->headerSnapshot($lease, $totals['tax']),
            ];

            if ($existing) {
                $existing->forceFill($values)->save();
                $invoice = $existing;
            } else {
                $number = (int) Invoice::query()
                    ->where('property_manager_id', $workspace->id)
                    ->max('number') + 1;

                $invoice = Invoice::query()->create([
                    ...$values,
                    'property_manager_id' => $workspace->id,
                    'unit_lease_id' => $lease->id,
                    'created_by' => $user?->id,
                    'number' => $number,
                ]);
            }

            foreach ($lines as $index => $line) {
                unset($line['slug']);

                $invoice->journalEntries()->create([
                    ...$line,
                    'property_manager_id' => $workspace->id,
                    'unit_lease_id' => $lease->id,
                    'sort_order' => $index,
                ]);
            }

            if ($existing) {
                $this->cascadeLaterInvoices($invoice);
            }

            return $invoice;
        });
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    private function normalizedLines(UnitLease $lease, PropertyManager $workspace, array $lines, mixed $invoiceDate): array
    {
        $normalized = [];

        foreach ($lines as $line) {
            $kind = JournalKind::fromInvoiceLine($line);

            if ($kind === null) {
                continue;
            }

            if (
                $kind === JournalKind::Utility
                && (! filled($line['journal_type_id'] ?? null) || ! filled($line['utility_billing'] ?? null))
            ) {
                continue;
            }

            $entryDate = $line['entry_date'] ?? null;

            if (! filled($entryDate)) {
                $entryDate = $invoiceDate;
            }

            if (! filled($entryDate)) {
                throw new InvalidArgumentException('Each journal line needs a date.');
            }

            $row = match ($kind) {
                JournalKind::Utility => $this->utilityLine($lease, $line, $entryDate),
                JournalKind::Debit, JournalKind::Credit => $this->typedLine($workspace, $kind, $line, $entryDate),
                JournalKind::Note => [
                    'journal_type_id' => null,
                    'kind' => $kind,
                    'entry_date' => $entryDate,
                    'amount' => 0,
                    'note' => $line['note'] ?? null,
                    'slug' => null,
                ],
            };

            $normalized[] = $row;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function utilityLine(UnitLease $lease, array $line, mixed $entryDate): array
    {
        $type = JournalType::query()
            ->where('property_manager_id', $lease->property_manager_id)
            ->where('kind', JournalKind::Utility)
            ->where('utility_profile_id', $lease->utility_profile_id)
            ->whereKey($line['journal_type_id'] ?? 0)
            ->with('tariffBands')
            ->firstOrFail();

        $previous = $this->nullableDecimal($line['previous_reading'] ?? null);
        $current = $this->nullableDecimal($line['current_reading'] ?? null);
        $consumption = $previous !== null && $current !== null
            ? round($current - $previous, 2)
            : $this->nullableDecimal($line['consumption'] ?? null);
        $calculated = $this->nullableDecimal($line['calculated_amount'] ?? null);

        if ($calculated === null && $consumption !== null) {
            $calculated = $type->calculateAmount($consumption) ?? 0.0;
        }

        $calculated ??= 0.0;
        $billing = UtilityBilling::from((string) $line['utility_billing']);
        $submittedCharged = $this->nullableDecimal($line['charged_amount'] ?? null)
            ?? $this->nullableDecimal($line['amount'] ?? null);
        $charged = $billing->chargedAmount($submittedCharged, $calculated);

        return [
            'journal_type_id' => $type->id,
            'kind' => JournalKind::Utility,
            'utility_service' => $type->slug,
            'utility_billing' => $billing,
            'entry_date' => $entryDate,
            'previous_reading' => $previous,
            'current_reading' => $current,
            'consumption' => $consumption,
            'calculated_amount' => $calculated,
            'amount' => $charged,
            'note' => $line['note'] ?? null,
            'slug' => $type->slug,
        ];
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function typedLine(PropertyManager $workspace, JournalKind $kind, array $line, mixed $entryDate): array
    {
        $type = JournalType::query()
            ->where('property_manager_id', $workspace->id)
            ->where('kind', $kind)
            ->whereKey($line['journal_type_id'] ?? 0)
            ->firstOrFail();

        return [
            'journal_type_id' => $type->id,
            'kind' => $kind,
            'entry_date' => $entryDate,
            'amount' => round((float) $line['amount'], 2),
            'note' => $line['note'] ?? null,
            'slug' => $type->slug,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function openingBalance(UnitLease $lease, array $attributes, ?Invoice $existing): float
    {
        if ($existing === null && array_key_exists('opening_balance', $attributes)) {
            return round((float) $attributes['opening_balance'], 2);
        }

        if ($existing) {
            return (float) (Invoice::precedingForLease(
                $lease->id,
                (string) $attributes['invoice_date'],
                $existing->id,
            )?->amount ?? 0);
        }

        return (float) (Invoice::latestForLease($lease)?->amount ?? 0);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return array{amount: float, calculated_util: float, charged_util: float, deposit_required: float, deposit_paid: float, tax: InvoiceTax}
     */
    private function totals(UnitLease $lease, float $openingBalance, array $lines, bool $skipTax = false): array
    {
        $calculatedUtil = 0.0;
        $chargedUtil = 0.0;
        $movement = 0.0;
        $taxable = 0.0;

        foreach ($lines as $line) {
            $kind = $line['kind'];
            $amount = (float) $line['amount'];

            if ($kind === JournalKind::Utility) {
                $calculatedUtil += (float) ($line['calculated_amount'] ?? 0);
                $chargedUtil += $amount;
                $movement += $amount;
                $taxable += $amount;
            } elseif ($kind === JournalKind::Debit) {
                $movement += $amount;
                $taxable += $amount;
            } elseif ($kind === JournalKind::Credit) {
                $movement -= $amount;
            }
        }

        $tax = $skipTax
            ? InvoiceTax::none()
            : InvoiceTax::forLandlord($lease->landlord, $taxable);
        $preTaxTotal = round($openingBalance + $movement, 2);

        return [
            'amount' => round($preTaxTotal + $tax->addedToTotal(), 2),
            'calculated_util' => round($calculatedUtil, 2),
            'charged_util' => round($chargedUtil, 2),
            'deposit_required' => $this->depositTotal($lease, 'deposit-reqd', $lines),
            'deposit_paid' => $this->depositTotal($lease, 'deposit-paid', $lines),
            'tax' => $tax,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function depositTotal(UnitLease $lease, string $slug, array $lines): float
    {
        $prior = (float) JournalEntry::query()
            ->where('unit_lease_id', $lease->id)
            ->whereHas('journalType', fn ($query) => $query->where('slug', $slug))
            ->sum('amount');

        $current = collect($lines)
            ->filter(fn (array $line): bool => ($line['slug'] ?? null) === $slug)
            ->sum(fn (array $line): float => (float) $line['amount']);

        return round($prior + $current, 2);
    }

    private function cascadeLaterInvoices(Invoice $invoice): void
    {
        $previousAmount = (float) $invoice->amount;

        foreach ($invoice->laterInvoices() as $later) {
            $movement = (float) $later->amount - (float) $later->opening_balance;
            $amount = round($previousAmount + $movement, 2);

            $later->forceFill([
                'opening_balance' => $previousAmount,
                'amount' => $amount,
            ])->save();

            $previousAmount = $amount;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function headerSnapshot(UnitLease $lease, InvoiceTax $tax): array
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
            'tax' => $tax->toSnapshot(),
        ];
    }

    private function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }
}
