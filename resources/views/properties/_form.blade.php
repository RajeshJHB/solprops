@php $property = $property ?? null; @endphp
<div class="space-y-3">
    <div>
        <label for="building_name" class="mb-1 block text-sm font-medium">Building name *</label>
        <input id="building_name" name="building_name" value="{{ old('building_name', $property?->building_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
    </div>
    <div>
        <label for="building_nick_name" class="mb-1 block text-sm font-medium">Building nick name * <span class="font-normal text-slate-500">(unique)</span></label>
        <input id="building_nick_name" name="building_nick_name" value="{{ old('building_nick_name', $property?->building_nick_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Address *</label>
        <textarea name="building_address" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('building_address', $property?->building_address) }}</textarea>
        @error('building_address')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Note</label>
        <textarea name="note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('note', $property?->note) }}</textarea>
    </div>
</div>
