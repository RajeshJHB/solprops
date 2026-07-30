<?php

namespace App\Http\Requests\Concerns;

use App\Models\Unit;
use Illuminate\Validation\Validator;

trait ValidatesUnitLease
{
    protected function prepareForValidation(): void
    {
        $monthToMonthRaw = $this->input('month_to_month');
        $deactivatedRaw = $this->input('lease_deactivated');

        // Hidden 0 + checkbox 1 can arrive as an array in multipart requests.
        $monthToMonth = $this->normalizeBooleanInput($monthToMonthRaw);
        $leaseDeactivated = $this->normalizeBooleanInput($deactivatedRaw);

        if ($leaseDeactivated) {
            $monthToMonth = false;
        }

        $this->merge([
            'month_to_month' => $monthToMonth,
            'lease_deactivated' => $leaseDeactivated,
            'lease_start_date' => $this->filled('lease_start_date') ? $this->input('lease_start_date') : null,
            'lease_end_date' => $this->filled('lease_end_date') ? $this->input('lease_end_date') : null,
            'lease_deactivated_on' => $this->filled('lease_deactivated_on') ? $this->input('lease_deactivated_on') : null,
        ]);
    }

    protected function normalizeBooleanInput(mixed $raw): bool
    {
        if (is_array($raw)) {
            $raw = in_array('1', $raw, true)
                || in_array(1, $raw, true)
                || in_array(true, $raw, true)
                || in_array('true', $raw, true)
                || in_array('on', $raw, true);
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<string, mixed>
     */
    protected function leaseRules(): array
    {
        return [
            'lease_start_date' => ['nullable', 'date'],
            'lease_end_date' => ['nullable', 'date', 'after_or_equal:lease_start_date'],
            'month_to_month' => ['sometimes', 'boolean'],
            'lease_deactivated' => ['sometimes', 'boolean'],
            'lease_deactivated_on' => ['nullable', 'date', 'required_if:lease_deactivated,true'],
            'lease_documents' => ['nullable', 'array', 'max:20'],
            'lease_documents.*' => ['file', 'max:10240'],
        ];
    }

    protected function withLeaseValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $monthToMonth = $this->boolean('month_to_month');
            $leaseDeactivated = $this->boolean('lease_deactivated');
            $start = $this->input('lease_start_date');
            $end = $this->input('lease_end_date');

            // Month-to-month does not need a fixed start/end pair.
            // Parentheses are required: && binds tighter than xor in PHP.
            if (! $monthToMonth && ! $leaseDeactivated && (filled($start) xor filled($end))) {
                $validator->errors()->add(
                    'lease_end_date',
                    'Provide both lease start and end dates, or choose month to month.'
                );
            }

            if (! $monthToMonth && filled($start) && filled($end) && $end < $start) {
                $validator->errors()->add(
                    'lease_end_date',
                    'The lease end date must be on or after the start date.'
                );
            }

            $active = Unit::isLeaseActive(
                $monthToMonth,
                $start,
                $end,
                leaseDeactivated: $leaseDeactivated,
            );

            /** @var Unit|null $unit */
            $unit = $this->route('unit');
            $unitAddress = $unit?->unit_address;

            if ($active && ! $this->filled('tenant_id')) {
                $validator->errors()->add('tenant_id', 'A tenant is required when the lease is active.');
            }

            if ($active && ! filled($unitAddress)) {
                $validator->errors()->add(
                    'unit_address',
                    'A unit address is required when the lease is active. Set it on the property page first.'
                );
            }

            $files = $this->file('lease_documents', []);

            if (! is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $index => $file) {
                if (! $file) {
                    continue;
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());

                if (! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'], true)) {
                    $validator->errors()->add(
                        "lease_documents.{$index}",
                        'Each file must be a PDF, JPG, PNG, DOC, or DOCX.'
                    );
                }
            }
        });
    }
}
