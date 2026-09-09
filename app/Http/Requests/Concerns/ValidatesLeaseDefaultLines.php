<?php

namespace App\Http\Requests\Concerns;

use App\Enums\JournalKind;
use App\Models\JournalType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

trait ValidatesLeaseDefaultLines
{
    /**
     * @return array<string, mixed>
     */
    protected function defaultLineRules(): array
    {
        return [
            'default_lines' => ['nullable', 'array', 'max:30'],
            'default_lines.*.kind' => ['nullable', Rule::in([JournalKind::Debit->value, JournalKind::Credit->value])],
            'default_lines.*.journal_type_id' => ['nullable', 'integer'],
            'default_lines.*.amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    protected function defaultLineAfter(): array
    {
        return [
            function (Validator $validator): void {
                $workspaceId = $this->user()?->activeWorkspaceId();

                foreach ($this->input('default_lines', []) as $index => $line) {
                    if (! is_array($line)) {
                        continue;
                    }

                    $hasKind = filled($line['kind'] ?? null);
                    $hasType = filled($line['journal_type_id'] ?? null);
                    $hasAmount = filled($line['amount'] ?? null);

                    if (! $hasKind && ! $hasType && ! $hasAmount) {
                        continue;
                    }

                    $kind = JournalKind::tryFrom((string) ($line['kind'] ?? ''));

                    if (! in_array($kind, [JournalKind::Debit, JournalKind::Credit], true)) {
                        $validator->errors()->add("default_lines.$index.kind", 'Select debit or credit.');

                        continue;
                    }

                    if (! $hasType) {
                        $validator->errors()->add("default_lines.$index.journal_type_id", 'Select a type.');
                    } elseif ($workspaceId && ! JournalType::query()
                        ->whereKey((int) $line['journal_type_id'])
                        ->where('property_manager_id', $workspaceId)
                        ->where('kind', $kind)
                        ->whereNull('utility_profile_id')
                        ->exists()) {
                        $validator->errors()->add("default_lines.$index.journal_type_id", 'Select a type for this debit or credit.');
                    }

                    if (! $hasAmount) {
                        $validator->errors()->add("default_lines.$index.amount", 'Enter an amount.');
                    }
                }
            },
        ];
    }
}
