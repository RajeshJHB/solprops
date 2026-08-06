<?php

namespace App\Http\Requests;

use App\Enums\LeaseEndReason;
use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UnitDeactivateRequest extends FormRequest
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
            'lease_deactivated_on' => ['required', 'date'],
            'lease_end_reason' => ['required', Rule::enum(LeaseEndReason::class)],
            'premature_confirmed' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Unit $unit */
            $unit = $this->route('unit');

            if (! $unit->isLeaseLocked()) {
                $validator->errors()->add('lease_deactivated_on', 'Only an active or upcoming lease can be deactivated.');

                return;
            }

            $date = $this->input('lease_deactivated_on');
            $reason = LeaseEndReason::tryFrom((string) $this->input('lease_end_reason'));
            $expected = Unit::resolveLeaseEndReason(
                (bool) $unit->month_to_month,
                is_string($date) ? $date : null,
                $unit->lease_end_date,
            );

            if ($reason && $expected && $reason !== $expected) {
                $validator->errors()->add(
                    'lease_end_reason',
                    'The lease end reason does not match the selected deactivation date.'
                );
            }

            if (
                $reason === LeaseEndReason::PrematureCancellation
                && ! $this->boolean('premature_confirmed')
            ) {
                $validator->errors()->add(
                    'premature_confirmed',
                    'Confirm that this is a premature lease cancellation.'
                );
            }
        });
    }
}
