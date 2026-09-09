@php
    $line = $line ?? [];
    $kind = $line['kind'] ?? '';
    $fieldsReadonly = $fieldsReadonly ?? false;
@endphp
<tr data-default-line>
    <td class="px-2 py-2">
        <select
            name="default_lines[{{ $index }}][kind]"
            data-kind
            @disabled($fieldsReadonly)
            class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
            <option value="">None</option>
            <option value="debit" @selected($kind === 'debit')>Debit (+)</option>
            <option value="credit" @selected($kind === 'credit')>Credit (-)</option>
        </select>
        @error("default_lines.$index.kind")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
    <td class="px-2 py-2">
        <select
            name="default_lines[{{ $index }}][journal_type_id]"
            data-type
            @disabled($fieldsReadonly)
            class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
            <option value="">—</option>
            @if($kind === 'debit')
                @foreach($debitTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) ($line['journal_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            @elseif($kind === 'credit')
                @foreach($creditTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) ($line['journal_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            @endif
        </select>
        @error("default_lines.$index.journal_type_id")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
    <td class="px-2 py-2">
        <input
            type="number"
            step="0.01"
            min="0"
            name="default_lines[{{ $index }}][amount]"
            value="{{ $line['amount'] ?? '' }}"
            data-amount
            @disabled($fieldsReadonly)
            class="w-28 rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
        @error("default_lines.$index.amount")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
</tr>
