<?php

namespace App\Http\Requests;

use App\Enums\LicenceTier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LicenceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRoleManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'licence_tier' => ['required', 'string', Rule::enum(LicenceTier::class)],
        ];
    }
}
