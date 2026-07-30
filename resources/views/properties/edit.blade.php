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

        <div class="space-y-4 border-t border-slate-100 pt-6">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Units</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Name, address, size, rooms, parking, and description. Lease information is managed under Property Details.
                </p>
            </div>

            @forelse($property->units as $unit)
                <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                    @include('units.partials.physical-fields', [
                        'unit' => $unit,
                        'nested' => true,
                    ])
                </div>
            @empty
                <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    No units yet.
                    <a href="{{ route('property-details.show', $property) }}" class="font-medium text-brand-hover hover:underline">Open Property Details</a>
                    to add a unit, then return here to set the unit name, address, and details.
                </p>
            @endforelse
        </div>

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('properties.show', $property) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
    <form method="POST" action="{{ route('properties.destroy', $property) }}" class="mt-8 border-t pt-6" onsubmit="return confirm('Delete this property and its units?')">
        @csrf
        @method('DELETE')
        <button class="text-sm font-medium text-red-600 hover:underline">Delete property</button>
    </form>
</div>
@endsection
