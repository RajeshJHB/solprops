@php
    $property = $property ?? null;
    $buildings = $buildings ?? collect();
    $lockBuilding = $lockBuilding ?? false;
    $needsLandlord = $needsLandlord ?? true;
    $copiedMainAddress = $property?->building_address;
    $buildingPayload = $buildings->map(fn ($building) => [
        'id' => $building->id,
        'address' => $building->building_address,
    ])->values();
@endphp

<form
    method="POST"
    action="{{ $formAction }}"
    class="space-y-6"
    data-property-address-form
    data-check-address-url="{{ $checkAddressUrl }}"
    data-buildings='@json($buildingPayload)'
    data-lock-building="{{ $lockBuilding ? '1' : '0' }}"
>
    @csrf

    <div>
        <label class="mb-1 block text-sm font-medium">Building *</label>
        @if($lockBuilding)
            <input type="hidden" name="property_id" value="{{ $property->id }}" data-building-select>
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">
                {{ $property->building_nick_name }} — {{ $property->building_name }}
            </p>
        @else
            <select name="property_id" required data-building-select class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select…</option>
                @foreach($buildings as $building)
                    <option
                        value="{{ $building->id }}"
                        @selected((string) old('property_id', $property?->id) === (string) $building->id)
                    >
                        {{ $building->building_nick_name }} — {{ $building->building_name }}
                    </option>
                @endforeach
            </select>
        @endif
        <p class="mt-1 text-xs text-slate-500">
            The building address is copied into Main address. Fill Billing Ref for this property.
        </p>
        @error('property_id')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if($needsLandlord)
        <div>
            <label class="mb-1 block text-sm font-medium">Landlord *</label>
            <select name="landlord_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select…</option>
                @foreach($landlords as $landlord)
                    <option value="{{ $landlord->id }}" @selected(old('landlord_id') == $landlord->id)>
                        {{ $landlord->unique_code }} — {{ $landlord->displayName() }}
                    </option>
                @endforeach
            </select>
            @error('landlord_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif

    @include('units.partials.physical-fields', [
        'unit' => null,
        'nested' => false,
        'requireAddress' => true,
        'lockAddress' => false,
        'requireMainAddress' => false,
        'lockMainAddress' => true,
        'copiedMainAddress' => $copiedMainAddress,
        'checkAddressUrl' => $checkAddressUrl,
    ])

    <div class="flex gap-3">
        <button
            data-save-property
            type="submit"
            class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
        >
            Save property
        </button>
        <a href="{{ $cancelUrl }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
    </div>
</form>
