<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class InvoiceImportRequest extends FormRequest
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
            'spreadsheet' => ['required', 'file', 'max:10240'],
            'from' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $file = $this->file('spreadsheet');

                if ($file === null) {
                    return;
                }

                $extension = strtolower((string) $file->getClientOriginalExtension());

                if ($extension !== 'xlsx') {
                    $validator->errors()->add('spreadsheet', 'Upload an Excel .xlsx file.');
                }
            },
        ];
    }
}
