@php
    $line = $line ?? [];
    $utilityTypes = $utilityTypes ?? collect();
    $selectedTypeId = (string) ($line['journal_type_id'] ?? '');
@endphp
<tr data-line="utility">
    <td class="px-2 py-2">
        <input type="hidden" name="lines[{{ $index }}][kind]" value="{{ filled($selectedTypeId) ? 'utility' : '' }}" data-utility-kind>
        <input type="hidden" name="lines[{{ $index }}][amount]" value="{{ $line['charged_amount'] ?? $line['amount'] ?? '' }}" data-utility-amount>
        <input type="date" name="lines[{{ $index }}][entry_date]" value="{{ $line['entry_date'] ?? '' }}" class="w-36 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <select name="lines[{{ $index }}][journal_type_id]" data-utility-type class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm">
            <option value="">None</option>
            @foreach($utilityTypes as $type)
                <option value="{{ $type->id }}" data-slug="{{ $type->slug }}" @selected($selectedTypeId === (string) $type->id)>{{ $type->name }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-2 py-2">
        <select name="lines[{{ $index }}][utility_billing]" data-utility-billing class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-sm">
            <option value="">—</option>
            @foreach(\App\Enums\UtilityBilling::cases() as $billing)
                <option value="{{ $billing->value }}" @selected(($line['utility_billing'] ?? '') === $billing->value)>{{ $billing->label() }}</option>
            @endforeach
        </select>
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" name="lines[{{ $index }}][previous_reading]" value="{{ $line['previous_reading'] ?? '' }}" data-prev-reading class="w-24 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" name="lines[{{ $index }}][current_reading]" value="{{ $line['current_reading'] ?? '' }}" data-curr-reading class="w-24 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" name="lines[{{ $index }}][consumption]" value="{{ $line['consumption'] ?? '' }}" data-consumption readonly class="w-24 rounded border border-slate-200 bg-slate-50 px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" name="lines[{{ $index }}][calculated_amount]" value="{{ $line['calculated_amount'] ?? '' }}" data-calculated class="w-24 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-2 py-2">
        <input type="number" step="0.01" name="lines[{{ $index }}][charged_amount]" value="{{ $line['charged_amount'] ?? '' }}" data-charged class="w-24 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
</tr>
