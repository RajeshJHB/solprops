<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesLeaseDefaultLines;
use App\Http\Requests\Concerns\ValidatesLeaseNoteLines;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitLeaseUtilityProfileUpdateRequest extends FormRequest
{
    use ValidatesLeaseDefaultLines;
    use ValidatesLeaseNoteLines;

    public function authorize(): bool
    {
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $workspaceId = $this->user()?->activeWorkspaceId();

        return [
            'utility_profile_id' => [
                'nullable',
                'integer',
                Rule::exists('utility_profiles', 'id')->where('property_manager_id', $workspaceId),
            ],
            ...$this->defaultLineRules(),
            ...$this->noteLineRules(),
            'save_defaults' => ['sometimes', 'boolean'],
        ];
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
