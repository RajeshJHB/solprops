<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;

trait ValidatesLeaseNoteLines
{
    /**
     * @return array<string, mixed>
     */
    protected function noteLineRules(): array
    {
        return [
            'note_lines' => ['nullable', 'array', 'max:30'],
            'note_lines.*.noted_on' => ['nullable', 'date'],
            'note_lines.*.amount' => ['nullable', 'numeric'],
            'note_lines.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    protected function noteLineAfter(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('note_lines', []) as $index => $line) {
                    if (! is_array($line)) {
                        continue;
                    }

                    $hasDate = filled($line['noted_on'] ?? null);
                    $hasAmount = filled($line['amount'] ?? null);
                    $hasNote = filled($line['note'] ?? null);

                    if (! $hasDate && ! $hasAmount && ! $hasNote) {
                        continue;
                    }

                    if (! $hasDate) {
                        $validator->errors()->add("note_lines.$index.noted_on", 'Enter a date.');
                    }

                    if (! $hasAmount) {
                        $validator->errors()->add("note_lines.$index.amount", 'Enter an amount.');
                    }
                }
            },
        ];
    }
}
