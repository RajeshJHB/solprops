@php
    $unit = $unit ?? null;
    $nested = ($nested ?? false) && $unit;
    $requireAddress = $requireAddress ?? false;
    $lockAddress = $lockAddress ?? false;
    $requireMainAddress = $requireMainAddress ?? false;
    $lockMainAddress = $lockMainAddress ?? $lockAddress;
    $checkAddressUrl = $checkAddressUrl ?? null;
    $fieldsReadonly = $fieldsReadonly ?? false;
    $inputName = fn (string $name): string => $nested
        ? 'units['.$unit->id.']['.$name.']'
        : $name;
    $oldKey = fn (string $name): string => $nested
        ? 'units.'.$unit->id.'.'.$name
        : $name;
    $controlClass = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $lockedControlClass = $controlClass.' cursor-not-allowed bg-slate-50 text-slate-700';
@endphp
<div class="grid gap-3 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Property Name @unless($fieldsReadonly)*@endunless</label>
        <input
            @unless($fieldsReadonly) name="{{ $inputName('unit_name') }}" required @endunless
            value="{{ old($oldKey('unit_name'), $unit?->unit_name) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
            placeholder="e.g. Flat 2, Shop A, Penthouse"
        >
        @error($oldKey('unit_name'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Main address @if($requireMainAddress && ! $lockMainAddress && ! $fieldsReadonly)*@endif</label>
        @if(($lockMainAddress && $lockAddress) || $fieldsReadonly)
            <input
                type="text"
                id="main_address"
                value="{{ $unit?->main_address ?? $copiedMainAddress ?? '' }}"
                readonly
                @disabled($fieldsReadonly)
                class="{{ $lockedControlClass }}"
            >
            @if($lockMainAddress)
                <p class="mt-1 text-xs text-slate-500">Copied from the selected building.</p>
            @endif
        @else
            <input
                id="main_address"
                name="{{ $inputName('main_address') }}"
                value="{{ old($oldKey('main_address'), $unit?->main_address ?? $copiedMainAddress ?? '') }}"
                @required($requireMainAddress && ! $lockMainAddress)
                @readonly($lockMainAddress)
                class="{{ $lockMainAddress ? $lockedControlClass : $controlClass }}"
            >
            @error($oldKey('main_address'))
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            @if($lockMainAddress)
                <p class="mt-1 text-xs text-slate-500">Copied from the selected building.</p>
            @endif
        @endif
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Billing Ref @if($requireAddress && ! $fieldsReadonly)*@endif</label>
        <input
            id="unit_address"
            @unless($fieldsReadonly) name="{{ $inputName('unit_address') }}" @endunless
            value="{{ old($oldKey('unit_address'), $unit?->unit_address) }}"
            @required($requireAddress && ! $fieldsReadonly)
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            @if($checkAddressUrl && ! $fieldsReadonly)
                autocomplete="off"
            @endif
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('unit_address'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <p id="unit_address_status" class="mt-1 text-xs text-slate-500" aria-live="polite">
            Must be unique for this building.
        </p>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Property Size</label>
        <input
            @unless($fieldsReadonly) name="{{ $inputName('unit_size') }}" @endunless
            value="{{ old($oldKey('unit_size'), $unit?->unit_size) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('unit_size'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Bedrooms</label>
        <input
            type="number"
            min="0"
            @unless($fieldsReadonly) name="{{ $inputName('bedrooms') }}" @endunless
            value="{{ old($oldKey('bedrooms'), $unit?->bedrooms) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('bedrooms'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Bathrooms</label>
        <input
            type="number"
            min="0"
            @unless($fieldsReadonly) name="{{ $inputName('bathrooms') }}" @endunless
            value="{{ old($oldKey('bathrooms'), $unit?->bathrooms) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('bathrooms'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="flex flex-wrap gap-4 md:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" @unless($fieldsReadonly) name="{{ $inputName('lounge') }}" @endunless value="1" @checked(old($oldKey('lounge'), $unit?->lounge ?? true)) @disabled($fieldsReadonly)>
            Lounge
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" @unless($fieldsReadonly) name="{{ $inputName('dining') }}" @endunless value="1" @checked(old($oldKey('dining'), $unit?->dining)) @disabled($fieldsReadonly)>
            Dining
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" @unless($fieldsReadonly) name="{{ $inputName('kitchen') }}" @endunless value="1" @checked(old($oldKey('kitchen'), $unit?->kitchen ?? true)) @disabled($fieldsReadonly)>
            Kitchen
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" @unless($fieldsReadonly) name="{{ $inputName('open_plan') }}" @endunless value="1" @checked(old($oldKey('open_plan'), $unit?->open_plan)) @disabled($fieldsReadonly)>
            Open plan
        </label>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Parking covered</label>
        <input
            type="number"
            min="0"
            @unless($fieldsReadonly) name="{{ $inputName('parking_covered') }}" @endunless
            value="{{ old($oldKey('parking_covered'), $unit?->parking_covered ?? 0) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('parking_covered'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Parking open</label>
        <input
            type="number"
            min="0"
            @unless($fieldsReadonly) name="{{ $inputName('parking_open') }}" @endunless
            value="{{ old($oldKey('parking_open'), $unit?->parking_open ?? 0) }}"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >
        @error($oldKey('parking_open'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Description</label>
        <textarea
            @unless($fieldsReadonly) name="{{ $inputName('description') }}" @endunless
            rows="3"
            @disabled($fieldsReadonly)
            @readonly($fieldsReadonly)
            class="{{ $fieldsReadonly ? $lockedControlClass : $controlClass }}"
        >{{ old($oldKey('description'), $unit?->description) }}</textarea>
        @error($oldKey('description'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
