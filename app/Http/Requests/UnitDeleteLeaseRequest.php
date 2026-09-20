<?php

namespace App\Http\Requests;

use App\Models\Unit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UnitDeleteLeaseRequest extends FormRequest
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
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Unit $unit */
            $unit = $this->route('unit');

            if (! $unit->canDeleteCurrentLease()) {
                $validator->errors()->add(
                    'unit',
                    'This lease cannot be deleted, or it has already been marked Deleted.'
                );
            }
        });
    }
}
