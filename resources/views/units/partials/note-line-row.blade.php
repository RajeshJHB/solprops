@php
    $line = $line ?? [];
    $fieldsReadonly = $fieldsReadonly ?? false;
@endphp
<tr data-note-line>
    <td class="px-2 py-2">
        <input
            type="date"
            name="note_lines[{{ $index }}][noted_on]"
            value="{{ $line['noted_on'] ?? '' }}"
            @disabled($fieldsReadonly)
            class="w-36 rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
        @error("note_lines.$index.noted_on")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
    <td class="px-2 py-2">
        <input
            type="number"
            step="0.01"
            name="note_lines[{{ $index }}][amount]"
            value="{{ $line['amount'] ?? '' }}"
            @disabled($fieldsReadonly)
            class="w-28 rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
        @error("note_lines.$index.amount")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
    <td class="px-2 py-2">
        <input
            type="text"
            name="note_lines[{{ $index }}][note]"
            value="{{ $line['note'] ?? '' }}"
            maxlength="255"
            @disabled($fieldsReadonly)
            class="w-full min-w-40 rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:bg-slate-50"
        >
        @error("note_lines.$index.note")
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </td>
</tr>
