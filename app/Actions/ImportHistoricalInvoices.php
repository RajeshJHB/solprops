<?php

namespace App\Actions;

use App\Enums\JournalKind;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\PropertyManager;
use App\Models\UnitLease;
use App\Models\User;
use App\Models\UtilityProfile;
use App\Support\DefaultJournalTypes;
use App\Support\HistoricalInvoiceSpreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImportHistoricalInvoices
{
    public function __construct(
        private IssueInvoice $issueInvoice,
        private HistoricalInvoiceSpreadsheet $spreadsheet,
    ) {}

    public function __invoke(UnitLease $lease, UploadedFile $file, User $user): int
    {
        $invoices = $this->spreadsheet->parse($file->getRealPath() ?: $file->getPathname());

        if ($invoices === []) {
            throw new InvalidArgumentException('No invoices were found in the spreadsheet.');
        }

        $workspace = $lease->propertyManager()->firstOrFail();
        DefaultJournalTypes::ensureFor($workspace);
        $this->ensureUtilityProfile($lease, $workspace, $invoices);

        $hasExisting = Invoice::query()->where('unit_lease_id', $lease->id)->exists();

        return (int) DB::transaction(function () use ($lease, $invoices, $user, $workspace, $hasExisting): int {
            foreach ($invoices as $index => $invoice) {
                $attributes = [
                    'invoice_date' => $invoice['invoice_date'],
                    'invoice_month' => substr($invoice['invoice_date'], 0, 7),
                    'description' => $invoice['legacy_number']
                        ? 'Imported from INV '.$invoice['legacy_number']
                        : 'Imported historical invoice',
                    'skip_tax' => true,
                    'lines' => $this->lines($lease, $workspace, $invoice, $index === 0 && ! $hasExisting),
                ];

                if ($index === 0 && ! $hasExisting) {
                    $attributes['opening_balance'] = $invoice['opening_balance'];
                }

                ($this->issueInvoice)($lease->fresh(), $attributes, $user);
            }

            return count($invoices);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $invoices
     */
    private function ensureUtilityProfile(UnitLease $lease, PropertyManager $workspace, array $invoices): void
    {
        $needsUtilities = collect($invoices)->contains(
            fn (array $invoice): bool => $invoice['utilities'] !== []
        );

        if (! $needsUtilities) {
            return;
        }

        $profile = $lease->utilityProfile
            ?? $workspace->utilityProfiles()->orderBy('id')->first();

        if ($profile === null) {
            $profile = UtilityProfile::query()->create([
                'property_manager_id' => $workspace->id,
                'name' => 'Imported utilities',
            ]);
        }

        DefaultJournalTypes::ensureUtilitiesFor($profile);

        if ((int) $lease->utility_profile_id !== (int) $profile->id) {
            $lease->assignUtilityProfile($profile->id);
            $lease->unsetRelation('utilityProfile');
        }
    }

    /**
     * @param  array<string, mixed>  $invoice
     * @return list<array<string, mixed>>
     */
    private function lines(UnitLease $lease, PropertyManager $workspace, array $invoice, bool $includeDeposits): array
    {
        $lines = [];

        foreach ($invoice['utilities'] as $utility) {
            $type = $this->utilityType($lease, (string) $utility['name']);

            $lines[] = [
                'kind' => JournalKind::Utility->value,
                'journal_type_id' => $type->id,
                'utility_billing' => $utility['billing']->value,
                'entry_date' => $utility['entry_date'],
                'previous_reading' => $utility['previous_reading'],
                'current_reading' => $utility['current_reading'],
                'consumption' => $utility['consumption'],
                'calculated_amount' => $utility['calculated_amount'] ?? 0,
                'charged_amount' => $utility['charged_amount'] ?? 0,
            ];
        }

        foreach ($invoice['entries'] as $entry) {
            $kind = $entry['kind'];

            if ($kind === JournalKind::Note) {
                $lines[] = [
                    'kind' => JournalKind::Note->value,
                    'entry_date' => $entry['entry_date'],
                    'note' => $entry['note'] ?? $entry['subtype'],
                ];

                continue;
            }

            $type = $this->typedJournal($workspace, $kind, (string) $entry['subtype']);

            $lines[] = [
                'kind' => $kind->value,
                'journal_type_id' => $type->id,
                'entry_date' => $entry['entry_date'],
                'amount' => $entry['amount'],
                'note' => $entry['note'],
            ];
        }

        if ($includeDeposits) {
            $required = round((float) $invoice['deposit_required'], 2);
            $paid = round((float) $invoice['deposit_paid'], 2);

            if ($required > 0) {
                $type = $this->typedJournal($workspace, JournalKind::Debit, 'Deposit Reqd');
                $lines[] = [
                    'kind' => JournalKind::Debit->value,
                    'journal_type_id' => $type->id,
                    'entry_date' => $invoice['invoice_date'],
                    'amount' => $required,
                ];
            }

            if ($paid > 0) {
                $type = $this->typedJournal($workspace, JournalKind::Credit, 'Deposit Paid');
                $lines[] = [
                    'kind' => JournalKind::Credit->value,
                    'journal_type_id' => $type->id,
                    'entry_date' => $invoice['invoice_date'],
                    'amount' => $paid,
                ];
            }
        }

        return $lines;
    }

    private function utilityType(UnitLease $lease, string $name): JournalType
    {
        $slug = Str::slug($name);
        $profileId = $lease->utility_profile_id;

        $type = JournalType::query()
            ->where('property_manager_id', $lease->property_manager_id)
            ->where('kind', JournalKind::Utility)
            ->where('utility_profile_id', $profileId)
            ->where(function ($query) use ($slug, $name): void {
                $query->where('slug', $slug)->orWhereRaw('LOWER(name) = ?', [Str::lower($name)]);
            })
            ->first();

        if ($type) {
            return $type;
        }

        $maxSort = (int) JournalType::query()
            ->where('property_manager_id', $lease->property_manager_id)
            ->where('kind', JournalKind::Utility)
            ->where('utility_profile_id', $profileId)
            ->max('sort_order');

        return JournalType::query()->create([
            'property_manager_id' => $lease->property_manager_id,
            'utility_profile_id' => $profileId,
            'kind' => JournalKind::Utility,
            'name' => $name,
            'slug' => $slug !== '' ? $slug : 'utility',
            'sort_order' => $maxSort + 1,
            'is_default' => false,
        ]);
    }

    private function typedJournal(PropertyManager $workspace, JournalKind $kind, string $name): JournalType
    {
        $slug = Str::slug($name);

        return JournalType::query()->firstOrCreate(
            [
                'property_manager_id' => $workspace->id,
                'kind' => $kind,
                'slug' => $slug !== '' ? $slug : 'other',
            ],
            [
                'name' => $name !== '' ? $name : 'Other',
                'sort_order' => 99,
                'is_default' => false,
            ],
        );
    }
}
