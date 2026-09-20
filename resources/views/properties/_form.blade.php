@php
    $property = $property ?? null;
    $fieldsReadonly = $fieldsReadonly ?? false;
    $controlClass = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    $lockedControlClass = 'w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700';
@endphp
<div class="space-y-3">
    <div>
        <label for="building_name" class="mb-1 block text-sm font-medium">Building name @unless($fieldsReadonly)*@endunless</label>
        <input
            id="building_name"
            @unless($fieldsReadonly) name="building_name" required @endunless
            value="{{ old('building_name', $property?->building_name) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
    </div>
    <div>
        <label for="building_nick_name" class="mb-1 block text-sm font-medium">Building nick name @unless($fieldsReadonly)*@endunless <span class="font-normal text-slate-500">(unique)</span></label>
        <input
            id="building_nick_name"
            @unless($fieldsReadonly) name="building_nick_name" required @endunless
            value="{{ old('building_nick_name', $property?->building_nick_name) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Address @unless($fieldsReadonly)*@endunless</label>
        <textarea
            @unless($fieldsReadonly) name="building_address" required @endunless
            rows="2"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >{{ old('building_address', $property?->building_address) }}</textarea>
        @error('building_address')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Note</label>
        <textarea
            @unless($fieldsReadonly) name="note" @endunless
            rows="2"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >{{ old('note', $property?->note) }}</textarea>
    </div>
</div>
