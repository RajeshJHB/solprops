<?php

namespace App\Http\Requests;

use App\Models\UnitLease;
use App\Support\ActiveRentalScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatementShowRequest extends FormRequest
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
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('statements.create', $this->only([
            'unit_lease_id',
            'start_date',
            'end_date',
            'status',
        ]));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'unit_lease_id' => 'lease ID',
            'start_date' => 'start date',
            'end_date' => 'end date',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $leaseId = (int) $this->input('unit_lease_id');

                if ($leaseId === 0 || UnitLease::query()->find($leaseId) === null) {
                    return;
                }

                if ($this->user()?->isRoleManager()) {
                    return;
                }

                $scope = ActiveRentalScope::forUser($this->user());

                if ($scope->isEmpty() || ! $scope->unitLeaseIds()->contains($leaseId)) {
                    $validator->errors()->add(
                        'unit_lease_id',
                        'Select a lease ID from your active portfolio.',
                    );
                }
            },
        ];
    }
}
