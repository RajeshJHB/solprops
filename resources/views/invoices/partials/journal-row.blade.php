@php
    $line = $line ?? [];
    $kind = $line['kind'] ?? '';
@endphp
<tr data-line="journal">
    <td class="px-2 py-2">
        <input type="date" name="lines[{{ $index }}][entry_date]" value="{{ $line['entry_date'] ?? '' }}" class="w-36 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <select name="lines[{{ $index }}][kind]" data-kind class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm">
            <option value="">None</option>
            <option value="debit" @selected($kind === 'debit')>Debit (+)</option>
            <option value="credit" @selected($kind === 'credit')>Credit (-)</option>
            <option value="note" @selected($kind === 'note')>Note</option>
        </select>
    </td>
    <td class="px-2 py-2">
        <select name="lines[{{ $index }}][journal_type_id]" data-type class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm">
            <option value="">—</option>
            @if($kind === 'debit')
                @foreach($debitTypes as $type)
                    <option value="{{ $type->id }}" data-slug="{{ $type->slug }}" @selected((string) ($line['journal_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            @elseif($kind === 'credit')
                @foreach($creditTypes as $type)
                    <option value="{{ $type->id }}" data-slug="{{ $type->slug }}" @selected((string) ($line['journal_type_id'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            @endif
        </select>
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" min="0" name="lines[{{ $index }}][amount]" value="{{ $line['amount'] ?? '' }}" data-amount class="w-28 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <input type="text" name="lines[{{ $index }}][note]" value="{{ $line['note'] ?? '' }}" class="w-full min-w-[10rem] rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
</tr>
