@php
    $unit = $unit ?? null;
    $nested = ($nested ?? false) && $unit;
    $requireAddress = $requireAddress ?? false;
    $lockAddress = $lockAddress ?? filled($unit);
    $checkAddressUrl = $checkAddressUrl ?? null;
    $inputName = fn (string $name): string => $nested
        ? 'units['.$unit->id.']['.$name.']'
        : $name;
    $oldKey = fn (string $name): string => $nested
        ? 'units.'.$unit->id.'.'.$name
        : $name;
@endphp
<div class="grid gap-3 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-sm font-medium">Unit name</label>
        <input name="{{ $inputName('unit_name') }}" value="{{ old($oldKey('unit_name'), $unit?->unit_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="e.g. Flat 2, Shop A, Penthouse">
        @error($oldKey('unit_name'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Unit address @if($requireAddress && ! $lockAddress)*@endif</label>
        @if($lockAddress)
            <input
                type="text"
                value="{{ $unit?->unit_address }}"
                readonly
                class="w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-700"
            >
            <p class="mt-1 text-xs text-slate-500">Unit address cannot be changed after the unit is created.</p>
        @else
            <input
                id="unit_address"
                name="{{ $inputName('unit_address') }}"
                value="{{ old($oldKey('unit_address'), $unit?->unit_address) }}"
                @required($requireAddress)
                @if($checkAddressUrl)
                    data-check-address-url="{{ $checkAddressUrl }}"
                    autocomplete="off"
                @endif
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
            @error($oldKey('unit_address'))
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
            @if($checkAddressUrl)
                <p id="unit_address_status" class="mt-1 text-xs text-slate-500" aria-live="polite">
                    Must be unique for this property.
                </p>
            @elseif($requireAddress)
                <p class="mt-1 text-xs text-slate-500">Must be unique for this property.</p>
            @endif
        @endif
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Unit size</label>
        <input name="{{ $inputName('unit_size') }}" value="{{ old($oldKey('unit_size'), $unit?->unit_size) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error($oldKey('unit_size'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Bedrooms</label>
        <input type="number" min="0" name="{{ $inputName('bedrooms') }}" value="{{ old($oldKey('bedrooms'), $unit?->bedrooms) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error($oldKey('bedrooms'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Bathrooms</label>
        <input type="number" min="0" name="{{ $inputName('bathrooms') }}" value="{{ old($oldKey('bathrooms'), $unit?->bathrooms) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error($oldKey('bathrooms'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="flex flex-wrap gap-4 md:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="{{ $inputName('lounge') }}" value="1" @checked(old($oldKey('lounge'), $unit?->lounge ?? true))>
            Lounge
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="{{ $inputName('dining') }}" value="1" @checked(old($oldKey('dining'), $unit?->dining))>
            Dining
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="{{ $inputName('kitchen') }}" value="1" @checked(old($oldKey('kitchen'), $unit?->kitchen ?? true))>
            Kitchen
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="{{ $inputName('open_plan') }}" value="1" @checked(old($oldKey('open_plan'), $unit?->open_plan))>
            Open plan
        </label>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Parking covered</label>
        <input type="number" min="0" name="{{ $inputName('parking_covered') }}" value="{{ old($oldKey('parking_covered'), $unit?->parking_covered ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error($oldKey('parking_covered'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Parking open</label>
        <input type="number" min="0" name="{{ $inputName('parking_open') }}" value="{{ old($oldKey('parking_open'), $unit?->parking_open ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        @error($oldKey('parking_open'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Description</label>
        <textarea name="{{ $inputName('description') }}" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old($oldKey('description'), $unit?->description) }}</textarea>
        @error($oldKey('description'))
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
