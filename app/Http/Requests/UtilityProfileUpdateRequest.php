<?php

namespace App\Http\Requests;

use App\Models\UtilityProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UtilityProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canConfigureUtilityTypes() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $profile = $this->route('utility_profile');

        if (! $profile instanceof UtilityProfile) {
            return [
                'name' => ['required', 'string', 'max:100'],
            ];
        }

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('utility_profiles', 'name')
                    ->where('property_manager_id', $profile->property_manager_id)
                    ->ignore($profile->id),
            ],
        ];
    }
}
