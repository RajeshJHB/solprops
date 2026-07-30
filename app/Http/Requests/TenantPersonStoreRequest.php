<?php

namespace App\Http\Requests;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use App\Enums\TenantPersonKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantPersonStoreRequest extends FormRequest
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
            'kind' => ['required', 'string', Rule::enum(TenantPersonKind::class)],
            'title' => ['nullable', 'string', Rule::enum(PersonTitle::class)],
            'name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'id_type' => ['nullable', 'string', Rule::enum(IdDocumentType::class)],
            'id_number' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string'],
        ];
    }
}
