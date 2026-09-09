<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UtilityProfileStoreRequest extends FormRequest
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
        $workspaceId = $this->user()?->activeWorkspaceId();

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('utility_profiles', 'name')->where('property_manager_id', $workspaceId),
            ],
        ];
    }
}
