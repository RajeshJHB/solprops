<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UnitLeaseDocumentStoreRequest extends FormRequest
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
            'lease_documents' => ['required', 'array', 'min:1', 'max:20'],
            'lease_documents.*' => ['required', 'file', 'max:10240'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $files = $this->file('lease_documents', []);

            if (! is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $index => $file) {
                if (! $file) {
                    continue;
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());

                if (! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'], true)) {
                    $validator->errors()->add(
                        "lease_documents.{$index}",
                        'Each file must be a PDF, JPG, PNG, DOC, or DOCX.'
                    );
                }
            }
        });
    }
}
