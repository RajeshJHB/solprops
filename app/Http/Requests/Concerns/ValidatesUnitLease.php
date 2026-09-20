<?php

namespace App\Http\Requests\Concerns;

use App\Models\Unit;
use App\Models\UnitLease;
use Illuminate\Validation\Validator;

trait ValidatesUnitLease
{
    protected function prepareForValidation(): void
    {
        $monthToMonthRaw = $this->input('month_to_month');
        $deactivatedRaw = $this->input('lease_deactivated');
        $renewing = $this->normalizeBooleanInput($this->input('renewing'));

        // Hidden 0 + checkbox 1 can arrive as an array in multipart requests.
        $monthToMonth = $this->normalizeBooleanInput($monthToMonthRaw);
        $leaseDeactivated = $this->normalizeBooleanInput($deactivatedRaw);

        if ($renewing) {
            $leaseDeactivated = false;
        }

        $forBusiness = $this->normalizeBooleanInput($this->input('for_business'));

        $this->merge([
            'editing' => $this->normalizeBooleanInput($this->input('editing')),
            'renewing' => $renewing,
            'month_to_month' => $monthToMonth,
            'for_business' => $forBusiness,
            'business_name' => $forBusiness && $this->filled('business_name')
                ? $this->string('business_name')->trim()->toString()
                : null,
            'lease_deactivated' => $leaseDeactivated,
            'lease_start_date' => $this->filled('lease_start_date') ? $this->input('lease_start_date') : null,
            'lease_end_date' => $this->filled('lease_end_date') ? $this->input('lease_end_date') : null,
            'month_to_month_start_date' => $this->filled('month_to_month_start_date')
                ? $this->input('month_to_month_start_date')
                : null,
            'lease_deactivated_on' => $leaseDeactivated && $this->filled('lease_deactivated_on')
                ? $this->input('lease_deactivated_on')
                : null,
            'utility_profile_id' => $this->filled('utility_profile_id') ? $this->input('utility_profile_id') : null,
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
            'renewing' => ['sometimes', 'boolean'],
            'editing' => ['sometimes', 'boolean'],
            'rental_id_action' => ['nullable', 'in:keep,new'],
            'lease_start_date' => ['nullable', 'date'],
            'lease_end_date' => ['nullable', 'date', 'after_or_equal:lease_start_date'],
            'month_to_month' => ['sometimes', 'boolean'],
            'month_to_month_start_date' => ['nullable', 'date', 'required_if:month_to_month,true'],
            'for_business' => ['sometimes', 'boolean'],
            'business_name' => ['nullable', 'string', 'max:255', 'required_if:for_business,true'],
            'lease_deactivated' => ['sometimes', 'boolean'],
            'lease_deactivated_on' => ['nullable', 'date', 'required_if:lease_deactivated,true'],
            'lease_documents' => ['nullable', 'array', 'max:20'],
            'lease_documents.*' => ['file', 'max:10240'],
        ];
    }

    protected function withLeaseValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Unit|null $unit */
            $unit = $this->route('unit');

            if (! $unit) {
                $lease = $this->route('unitLease');
                $unit = $lease instanceof UnitLease ? $lease->unit : null;
            }

            if ($unit?->isLeaseLocked() && ! $this->boolean('editing') && ! $this->boolean('renewing')) {
                $validator->errors()->add(
                    'lease_start_date',
                    'This lease is read-only. Open Edit to make changes.'
                );

                return;
            }

            $monthToMonth = $this->boolean('month_to_month');
            $leaseDeactivated = $this->boolean('lease_deactivated');
            $renewing = $this->boolean('renewing');
            $start = $this->input('lease_start_date');
            $end = $this->input('lease_end_date');
            $m2mStart = $this->input('month_to_month_start_date');

            if ($renewing && $unit && ! $unit->canStartOrRenewLease()) {
                $validator->errors()->add('renewing', 'Renew lease is only available when the current lease is not active.');
            }

            if ($renewing && $unit && ! $unit->tenant_id) {
                $validator->errors()->add('tenant_id', 'A tenant is required to renew a lease.');
            }

            if ($monthToMonth && ! filled($m2mStart)) {
                $validator->errors()->add(
                    'month_to_month_start_date',
                    'A month-to-month start date is required when month to month is selected.'
                );
            }

            if ($this->boolean('for_business') && ! filled($this->input('business_name'))) {
                $validator->errors()->add(
                    'business_name',
                    'A business name is required when the lease is for a business.'
                );
            }

            // Fixed-term pair is required only when not on month-to-month.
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
                monthToMonthStartDate: $m2mStart,
            );

            $lease = $this->route('unitLease');
            $existingActive = $lease instanceof UnitLease
                ? $lease->existingActiveLeaseForIdentity()
                : $unit?->existingActiveLeaseForIdentity();

            if ($active && $existingActive) {
                $validator->errors()->add(
                    'lease_start_date',
                    'This property already has '.$existingActive->rentalIdLabel().' as its active lease ID. This lease cannot become active.',
                );
            }

            $unitAddress = $unit?->unit_address;
            $tenantId = $renewing && $unit ? $unit->tenant_id : $this->input('tenant_id');

            if ($active && ! filled($tenantId)) {
                $validator->errors()->add('tenant_id', 'A tenant is required when the lease is active.');
            }

            if ($active && ! filled($unitAddress)) {
                $validator->errors()->add(
                    'unit_address',
                    'A billing ref is required when the lease is active. Set it on the property page first.'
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
