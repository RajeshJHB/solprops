@extends('layouts.app')

@section('title', 'Edit property')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Edit property</h1>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('properties.update', $property) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('properties._form', ['property' => $property, 'configurations' => $configurations])

        @if($property->unit_configuration === \App\Enums\UnitConfiguration::Single)
            <div class="space-y-4 border-t border-slate-100 pt-6">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Details</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Name, address, size, rooms, parking, and description. Lease information is managed under Property Details.
                    </p>
                </div>

                @forelse($property->units as $unit)
                    @include('units.partials.physical-fields', [
                        'unit' => $unit,
                        'nested' => true,
                    ])
                    <button
                        type="submit"
                        form="delete-unit-{{ $unit->id }}"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                        onclick="return confirm({{ \Illuminate\Support\Js::from('Delete this unit and the property? Related rental IDs will be kept with status Deleted Prop.') }})"
                    >
                        Delete unit
                    </button>
                @empty
                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                        No unit yet.
                        <a href="{{ route('property-details.show', $property) }}" class="font-medium text-brand-hover hover:underline">Open Property Details</a>
                        to add one.
                    </p>
                @endforelse
            </div>
        @else
            <div class="space-y-3 border-t border-slate-100 pt-6">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Units</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Each unit is edited separately so details stay clear for multi-unit buildings.
                    </p>
                </div>

                @forelse($property->units as $unit)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $unit->displayName() }}</p>
                            <p class="text-xs text-slate-500">{{ $unit->unit_address ?: 'No address set' }}</p>
                        </div>
                        <a
                            href="{{ route('properties.units.edit', [$property, $unit]) }}"
                            class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover"
                        >
                            Edit unit
                        </a>
                    </div>
                @empty
                    <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                        No units yet.
                        <a href="{{ route('properties.units.create', $property) }}" class="font-medium text-brand-hover hover:underline">Add a unit</a>.
                    </p>
                @endforelse
            </div>
        @endif

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('properties.show', $property) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
    @if($property->unit_configuration === \App\Enums\UnitConfiguration::Single)
        @foreach($property->units as $unit)
            <form id="delete-unit-{{ $unit->id }}" method="POST" action="{{ route('units.destroy', $unit) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif
    <form method="POST" action="{{ route('properties.destroy', $property) }}" class="mt-8 border-t pt-6" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete this property and its units? Related rental IDs will be kept with status Deleted Prop.') }})">
        @csrf
        @method('DELETE')
        <button class="text-sm font-medium text-red-600 hover:underline">Delete property</button>
    </form>
</div>
@endsection
