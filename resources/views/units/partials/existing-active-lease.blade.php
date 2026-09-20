@if($existingActiveLease ?? null)
    @php
        $existingActiveUrl = $existingActiveLease->isCurrentOnUnit() && $existingActiveLease->unit
            ? route('units.edit', array_filter([
                'unit' => $existingActiveLease->unit,
                'from' => $from ?? null,
            ]))
            : route('property-details.rental-ids.edit', $existingActiveLease);
    @endphp
    <p class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-950">
        Existing Active Lease ID -
        <a href="{{ $existingActiveUrl }}" class="font-medium text-brand-hover hover:underline">{{ $existingActiveLease->rentalIdLabel() }}</a>
    </p>
@endif
