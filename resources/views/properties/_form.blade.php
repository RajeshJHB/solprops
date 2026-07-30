@php $property = $property ?? null; @endphp
<div class="space-y-3">
    <div>
        <label class="mb-1 block text-sm font-medium">Building name *</label>
        <input name="building_name" value="{{ old('building_name', $property?->building_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Building nick name * <span class="font-normal text-slate-500">(unique)</span></label>
        <input name="building_nick_name" value="{{ old('building_nick_name', $property?->building_nick_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Address</label>
        <textarea name="building_address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('building_address', $property?->building_address) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Single / multiple units *</label>
        <select name="unit_configuration" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @foreach($configurations as $configuration)
                <option value="{{ $configuration->value }}" @selected(old('unit_configuration', $property?->unit_configuration?->value) === $configuration->value)>
                    {{ $configuration->label() }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Note</label>
        <textarea name="note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('note', $property?->note) }}</textarea>
    </div>
</div>
