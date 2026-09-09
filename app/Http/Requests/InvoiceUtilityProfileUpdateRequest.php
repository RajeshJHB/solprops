<?php

namespace App\Http\Requests;

use App\Models\UnitLease;
use App\Models\UtilityProfile;
use App\Support\ActiveRentalScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceUtilityProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('utility_profile_id') && ! filled($this->input('utility_profile_id'))) {
            $this->merge(['utility_profile_id' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unit_lease_id' => ['required', 'integer', Rule::exists('unit_leases', 'id')],
            'utility_profile_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $lease = $this->visibleLease();

                if ($lease === null) {
                    if ((int) $this->input('unit_lease_id') > 0) {
                        $validator->errors()->add(
                            'unit_lease_id',
                            'Select a lease ID from your active portfolio.',
                        );
                    }

                    return;
                }

                $profileId = $this->input('utility_profile_id');

                if (! filled($profileId)) {
                    return;
                }

                $belongs = UtilityProfile::query()
                    ->whereKey((int) $profileId)
                    ->where('property_manager_id', $lease->property_manager_id)
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add(
                        'utility_profile_id',
                        'Select a utility profile for this lease ID.',
                    );
                }
            },
        ];
    }

    private function visibleLease(): ?UnitLease
    {
        $leaseId = (int) $this->input('unit_lease_id');

        if ($leaseId === 0) {
            return null;
        }

        $lease = UnitLease::query()->find($leaseId);

        if ($lease === null) {
            return null;
        }

        if ($this->user()?->isRoleManager()) {
            return $lease;
        }

        $scope = ActiveRentalScope::forUser($this->user());

        if ($scope->isEmpty() || ! $scope->unitLeaseIds()->contains($leaseId)) {
            return null;
        }

        return $lease;
    }
}
