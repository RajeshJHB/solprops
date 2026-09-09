<?php

namespace App\Http\Requests;

use App\Enums\JournalKind;
use App\Models\JournalType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class JournalTypeUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $journalType = $this->route('journalType');

        if ($journalType instanceof JournalType && $journalType->kind === JournalKind::Utility) {
            return $user?->canConfigureUtilityTypes() ?? false;
        }

        return $user?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
