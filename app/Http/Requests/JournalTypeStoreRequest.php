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
        return $this->user()?->isPropertyManager() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(array_map(
                fn (JournalKind $kind): string => $kind->value,
                JournalKind::listable(),
            ))],
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
