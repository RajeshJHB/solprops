<?php

namespace App\Http\Requests;

use App\Enums\JournalKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JournalTypeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user?->isPropertyManager()) {
            return false;
        }

        if ($this->input('kind') === JournalKind::Utility->value) {
            return $user->canConfigureUtilityTypes();
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = $this->user()?->activeWorkspaceId();

        return [
            'kind' => ['required', Rule::in(array_map(
                fn (JournalKind $kind): string => $kind->value,
                JournalKind::listable(),
            ))],
            'name' => ['required', 'string', 'max:100'],
            'utility_profile_id' => [
                Rule::requiredIf($this->input('kind') === JournalKind::Utility->value),
                'nullable',
                'integer',
                Rule::exists('utility_profiles', 'id')->where('property_manager_id', $workspaceId),
            ],
        ];
    }
}
