<?php

namespace App\Http\Requests;

use App\Enums\IdDocumentType;
use App\Enums\PersonTitle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantUpdateRequest extends FormRequest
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
            'title' => ['nullable', 'string', Rule::enum(PersonTitle::class)],
            'name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_registration_number' => ['nullable', 'string', 'max:100'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'primary_phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'id_type' => ['nullable', 'string', Rule::enum(IdDocumentType::class)],
            'id_number' => ['nullable', 'string', 'max:100'],
            'work_address' => ['nullable', 'string'],
            'other_address' => ['nullable', 'string'],
            'reference' => ['nullable', 'string'],
            'other_information' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array', 'max:20'],
            'attachments.*' => ['file', 'extensions:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'attachment_notes' => ['nullable', 'array'],
            'attachment_notes.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
