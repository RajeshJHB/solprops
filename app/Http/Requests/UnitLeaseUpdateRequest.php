<?php

namespace App\Http\Requests;

use App\Enums\LeaseEndReason;
use App\Http\Requests\Concerns\ValidatesLeaseDefaultLines;
use App\Http\Requests\Concerns\ValidatesLeaseNoteLines;
use App\Http\Requests\Concerns\ValidatesUnitLease;
use App\Models\UnitLease;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UnitLeaseUpdateRequest extends FormRequest
{
    use ValidatesLeaseDefaultLines;
    use ValidatesLeaseNoteLines;
    use ValidatesUnitLease;

    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var UnitLease $lease */
        $lease = $this->route('unitLease');
        $portfolioId = $lease->property_manager_id;

        return [
            'landlord_id' => [
                'required',
                'integer',
                Rule::exists('landlords', 'id')->where('property_manager_id', $portfolioId),
            ],
            'manager_id' => [
                'nullable',
                'integer',
                Rule::exists('managers', 'id')->where('property_manager_id', $portfolioId),
            ],
            'landlord_bank_account_id' => ['nullable', 'integer', 'exists:landlord_bank_accounts,id'],
            'tenant_id' => [
                'nullable',
                'integer',
                Rule::exists('tenants', 'id')->where('property_manager_id', $portfolioId),
            ],
            'utility_profile_id' => [
                'nullable',
                'integer',
                Rule::exists('utility_profiles', 'id')->where('property_manager_id', $portfolioId),
            ],
            'lease_end_reason' => ['nullable', Rule::enum(LeaseEndReason::class), 'required_if:lease_deactivated,true'],
            ...$this->leaseRules(),
            ...$this->defaultLineRules(),
            ...$this->noteLineRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->withLeaseValidator($validator);
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...$this->defaultLineAfter(),
            ...$this->noteLineAfter(),
        ];
    }
}
