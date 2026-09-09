@php
    $band = $band ?? [];
    $units = is_array($band) ? ($band['units'] ?? '') : $band->units;
    $cost = is_array($band) ? ($band['cost_per_unit'] ?? '') : $band->cost_per_unit;
    $factor = is_array($band) ? ($band['factor'] ?? '1') : $band->factor;
@endphp
<tr>
    <td class="px-3 py-2 text-slate-500" data-band-label>{{ is_numeric($index) ? $index + 1 : '' }}</td>
    <td class="px-3 py-2 text-slate-600" data-band-range></td>
    <td class="px-3 py-2">
        <input type="text" inputmode="decimal" name="bands[{{ $index }}][units]" value="{{ $units }}" data-band-units class="w-28 rounded border border-slate-300 bg-white px-2 py-1 text-sm" placeholder="Rest">
    </td>
    <td class="px-3 py-2">
        <input type="text" inputmode="decimal" name="bands[{{ $index }}][cost_per_unit]" value="{{ $cost }}" data-band-cost class="w-32 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
    <td class="px-3 py-2">
        <input type="text" inputmode="decimal" name="bands[{{ $index }}][factor]" value="{{ $factor === '' || $factor === null ? '1' : $factor }}" data-band-factor class="w-24 rounded border border-slate-300 bg-white px-2 py-1 text-sm">
    </td>
</tr>
