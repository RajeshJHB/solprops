@extends('layouts.app')

@section('title', $property->building_name)

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $property->building_name }}</h1>
                <p class="text-sm text-slate-600">{{ $property->building_nick_name }} · {{ $property->unit_configuration->label() }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('properties.edit', $property) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Edit property</a>
                <a href="{{ route('properties.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Exit</a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        <p class="text-sm text-slate-700">{{ $property->building_address ?: 'No address set.' }}</p>
        @if($property->note)
            <p class="mt-2 text-sm text-slate-500">{{ $property->note }}</p>
        @endif
    </div>

    <div class="space-y-4">
        @php
            $isSingleUnit = $property->unit_configuration === \App\Enums\UnitConfiguration::Single;
        @endphp
        <div class="grid grid-cols-3 items-center gap-3">
            <h2 class="justify-self-start text-lg font-semibold text-slate-900">{{ $isSingleUnit ? 'Details' : 'Units' }}</h2>
            <div class="justify-self-center">
                @if(! $isSingleUnit)
                    <a
                        href="{{ route('properties.units.create', $property) }}"
                        class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover"
                    >
                        Add unit
                    </a>
                @endif
            </div>
            <div></div>
        </div>

        @forelse($property->units as $unit)
            @php
                $status = $unit->currentLeaseStatus();
                $statusClasses = match ($status) {
                    'active' => 'bg-emerald-100 text-emerald-800',
                    'expired' => 'bg-red-100 text-red-800',
                    'upcoming' => 'bg-amber-100 text-amber-800',
                    default => 'bg-slate-200 text-slate-700',
                };
            @endphp
            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $unit->displayName() }}</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $unit->unit_custom_id ? $unit->rentalIdLabel() : 'No rental ID' }}
                            ·
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusClasses }}">
                                {{ $unit->leaseStatusLabel() }}
                            </span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ route('properties.units.edit', [$property, $unit]) }}"
                            class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover"
                        >
                            Edit {{ $isSingleUnit ? 'Details' : 'unit' }}
                        </a>
                    </div>
                </div>

                <dl class="grid gap-3 text-sm md:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Address</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->unit_address ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Size</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->unit_size ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Beds / baths</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->bedrooms ?? '—' }} / {{ $unit->bathrooms ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Parking</dt>
                        <dd class="font-medium text-slate-800">{{ (int) $unit->parking_covered }} covered · {{ (int) $unit->parking_open }} open</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Landlord</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->landlord?->displayName() ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Tenant</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->tenant?->displayName() ?: 'Vacant' }}</dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-slate-500">Rooms</dt>
                        <dd class="font-medium text-slate-800">
                            @php
                                $rooms = collect([
                                    $unit->lounge ? 'Lounge' : null,
                                    $unit->dining ? 'Dining' : null,
                                    $unit->kitchen ? 'Kitchen' : null,
                                    $unit->open_plan ? 'Open plan' : null,
                                ])->filter()->values();
                            @endphp
                            {{ $rooms->isNotEmpty() ? $rooms->join(', ') : '—' }}
                        </dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-slate-500">Description</dt>
                        <dd class="font-medium text-slate-800">{{ $unit->description ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        @empty
            <div class="rounded-lg border border-slate-200 bg-white p-6 text-sm text-slate-500">
                No units yet.
                <a href="{{ route('properties.units.create', $property) }}" class="font-medium text-brand-hover hover:underline">Add the first unit</a>.
            </div>
        @endforelse
    </div>
</div>
@endsection
