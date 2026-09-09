<?php

namespace App\Http\Requests;

use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
use App\Models\Invoice;
use App\Models\JournalType;
use App\Models\UnitLease;
use App\Models\UtilityProfile;
use App\Support\ActiveRentalScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unit_lease_id' => ['required', 'integer', Rule::exists('unit_leases', 'id')],
            'utility_profile_id' => ['nullable', 'integer'],
            'invoice_date' => ['required', 'date'],
            'invoice_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'lines' => ['nullable', 'array', 'max:60'],
            'lines.*.kind' => ['nullable', Rule::enum(JournalKind::class)],
            'lines.*.entry_date' => ['nullable', 'date'],
            'lines.*.journal_type_id' => ['nullable', 'integer'],
            'lines.*.utility_billing' => ['nullable', Rule::enum(UtilityBilling::class)],
            'lines.*.previous_reading' => ['nullable', 'numeric'],
            'lines.*.current_reading' => ['nullable', 'numeric'],
            'lines.*.consumption' => ['nullable', 'numeric'],
            'lines.*.calculated_amount' => ['nullable', 'numeric'],
            'lines.*.charged_amount' => ['nullable', 'numeric'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('utility_profile_id') && ! filled($this->input('utility_profile_id'))) {
            $this->merge(['utility_profile_id' => null]);
        }

        $invoiceDate = $this->input('invoice_date');
        $lines = $this->input('lines', []);

        if (! is_array($lines) || ! filled($invoiceDate)) {
            return;
        }

        foreach ($lines as $index => $line) {
            if (! is_array($line) || filled($line['entry_date'] ?? null)) {
                continue;
            }

            $lines[$index]['entry_date'] = $invoiceDate;
        }

        $this->merge(['lines' => $lines]);
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();
                $leaseId = (int) $this->input('unit_lease_id');

                if ($leaseId === 0) {
                    return;
                }

                $lease = UnitLease::query()->find($leaseId);

                if ($lease === null) {
                    return;
                }

                $routeInvoice = $this->route('invoice');

                if ($routeInvoice instanceof Invoice && (int) $routeInvoice->unit_lease_id !== $leaseId) {
                    $validator->errors()->add(
                        'unit_lease_id',
                        'This invoice belongs to a different lease ID.',
                    );
                }

                if (! $user?->isRoleManager()) {
                    $scope = ActiveRentalScope::forUser($user);

                    if ($scope->isEmpty() || ! $scope->unitLeaseIds()->contains($leaseId)) {
                        $validator->errors()->add(
                            'unit_lease_id',
                            'Select a lease ID from your active portfolio.',
                        );
                    }
                }

                $profileId = $this->utilityProfileIdFor($lease);

                if ($this->exists('utility_profile_id') && $profileId !== null) {
                    $belongs = UtilityProfile::query()
                        ->whereKey($profileId)
                        ->where('property_manager_id', $lease->property_manager_id)
                        ->exists();

                    if (! $belongs) {
                        $validator->errors()->add(
                            'utility_profile_id',
                            'Select a utility profile for this lease ID.',
                        );
                        $profileId = $lease->utility_profile_id ? (int) $lease->utility_profile_id : null;
                    }
                }

                $maxUtilityLines = $profileId === null
                    ? 0
                    : JournalType::query()
                        ->where('kind', JournalKind::Utility)
                        ->where('utility_profile_id', $profileId)
                        ->count();

                $utilityRowCount = $this->utilityLineCount();

                if ($utilityRowCount > $maxUtilityLines) {
                    $validator->errors()->add(
                        'lines',
                        $maxUtilityLines === 0
                            ? 'This lease ID has no utilities to bill for the selected profile.'
                            : 'You can add at most '.$maxUtilityLines.' utility line'.($maxUtilityLines === 1 ? '' : 's').' for this profile.',
                    );
                }

                foreach ($this->input('lines', []) as $index => $line) {
                    $kind = JournalKind::fromInvoiceLine($line);

                    if ($kind === null || ($kind === JournalKind::Utility && ! filled($line['journal_type_id'] ?? null))) {
                        continue;
                    }

                    if (! filled($line['entry_date'] ?? null)) {
                        $validator->errors()->add("lines.$index.entry_date", 'Enter a date for this line.');
                    }

                    if ($kind === JournalKind::Utility) {
                        if (! filled($line['journal_type_id'] ?? null)) {
                            $validator->errors()->add("lines.$index.journal_type_id", 'Select a utility.');
                        } elseif (! $profileId || ! JournalType::query()
                            ->whereKey((int) $line['journal_type_id'])
                            ->where('kind', JournalKind::Utility)
                            ->where('utility_profile_id', $profileId)
                            ->exists()) {
                            $validator->errors()->add("lines.$index.journal_type_id", 'Select a utility from this lease ID’s profile.');
                        }

                        if (! filled($line['utility_billing'] ?? null)) {
                            $validator->errors()->add("lines.$index.utility_billing", 'Select PrePaid or PostPaid.');
                        }
                    }

                    if (in_array($kind, [JournalKind::Debit, JournalKind::Credit], true)) {
                        if (! filled($line['journal_type_id'] ?? null)) {
                            $validator->errors()->add("lines.$index.journal_type_id", 'Select a type.');
                        }

                        if (! filled($line['amount'] ?? null)) {
                            $validator->errors()->add("lines.$index.amount", 'Enter an amount.');
                        }
                    }

                    if ($kind === JournalKind::Note && ! filled($line['note'] ?? null)) {
                        $validator->errors()->add("lines.$index.note", 'Enter the note text.');
                    }
                }
            },
        ];
    }

    private function utilityProfileIdFor(UnitLease $lease): ?int
    {
        if ($this->exists('utility_profile_id')) {
            $value = $this->input('utility_profile_id');

            return filled($value) ? (int) $value : null;
        }

        return $lease->utility_profile_id ? (int) $lease->utility_profile_id : null;
    }

    private function utilityLineCount(): int
    {
        return collect($this->input('lines', []))
            ->filter(function (mixed $line): bool {
                if (! is_array($line)) {
                    return false;
                }

                return array_key_exists('utility_billing', $line)
                    || array_key_exists('previous_reading', $line)
                    || ($line['kind'] ?? '') === JournalKind::Utility->value;
            })
            ->count();
    }
}
