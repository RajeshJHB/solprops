<?php

namespace App\Http\Requests;

use App\Enums\JournalKind;
use App\Enums\UtilityBilling;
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

                if (! $user?->isRoleManager()) {
                    $scope = ActiveRentalScope::forUser($user);

                    if ($scope->isEmpty() || ! $scope->unitLeaseIds()->contains($leaseId)) {
                        $validator->errors()->add(
                            'unit_lease_id',
                            'Select a rental ID from your active portfolio.',
                        );
                    }
                }

                foreach ($this->input('lines', []) as $index => $line) {
                    $kind = JournalKind::tryFrom((string) ($line['kind'] ?? ''));

                    if ($kind === null && filled($line['journal_type_id'] ?? null) && filled($line['utility_billing'] ?? null)) {
                        $kind = JournalKind::Utility;
                    }

                    if ($kind === null || ($kind === JournalKind::Utility && ! filled($line['journal_type_id'] ?? null))) {
                        continue;
                    }

                    if (! filled($line['entry_date'] ?? null)) {
                        $validator->errors()->add("lines.$index.entry_date", 'Enter a date for this line.');
                    }

                    if ($kind === JournalKind::Utility) {
                        if (! filled($line['journal_type_id'] ?? null)) {
                            $validator->errors()->add("lines.$index.journal_type_id", 'Select a utility.');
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
}
