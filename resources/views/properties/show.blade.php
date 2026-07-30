@extends('layouts.app')

@section('title', $property->building_name)

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $property->building_name }}</h1>
            <p class="text-sm text-slate-600">{{ $property->building_nick_name }} · {{ $property->unit_configuration->label() }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('property-details.show', $property) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Details</a>
            <a href="{{ route('properties.edit', $property) }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Edit</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <p class="mb-6 text-sm text-slate-700">{{ $property->building_address ?: 'No address set.' }}</p>
    @if($property->note)<p class="mb-6 text-sm text-slate-500">{{ $property->note }}</p>@endif

    <h2 class="mb-3 text-lg font-semibold">Units</h2>
    <div class="mb-8 space-y-3 text-sm">
        @forelse($property->units as $unit)
            <div class="rounded-lg border border-slate-100 px-3 py-3">
                <p class="font-medium text-slate-800">{{ $unit->displayName() }}</p>
                <dl class="mt-2 grid gap-2 md:grid-cols-2">
                    <div><dt class="text-slate-500">Address</dt><dd>{{ $unit->unit_address ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Size</dt><dd>{{ $unit->unit_size ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Bedrooms</dt><dd>{{ $unit->bedrooms ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Bathrooms</dt><dd>{{ $unit->bathrooms ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Parking</dt><dd>{{ (int) $unit->parking_covered }} covered · {{ (int) $unit->parking_open }} open</dd></div>
                    <div class="md:col-span-2"><dt class="text-slate-500">Description</dt><dd>{{ $unit->description ?: '—' }}</dd></div>
                </dl>
            </div>
        @empty
            <p class="text-slate-500">No units yet. Add one from Property Details, then edit this property to set the unit name, address, and details.</p>
        @endforelse
    </div>

    <h2 class="mb-3 text-lg font-semibold">Leases</h2>
    <ul class="space-y-2 text-sm">
        @forelse($property->units as $unit)
            <li class="flex justify-between rounded-lg border border-slate-100 px-3 py-2">
                <span>
                    <a href="{{ route('units.show', $unit) }}" class="font-medium text-brand-hover hover:underline">{{ $unit->displayName() }}</a>
                    · {{ $unit->landlord->displayName() }}
                    @if($unit->tenant) · {{ $unit->tenant->displayName() }}@endif
                </span>
                <span class="{{ $unit->rental_active ? 'text-emerald-600' : 'text-slate-400' }}">{{ $unit->rental_active ? 'Active' : 'Inactive' }}</span>
            </li>
        @empty
            <li class="text-slate-500">No units yet.</li>
        @endforelse
    </ul>
</div>
@endsection
