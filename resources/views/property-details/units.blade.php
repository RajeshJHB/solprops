@extends('layouts.app')

@section('title', $property->building_name.' units')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $property->building_name }}</h1>
            <p class="text-sm text-slate-600">{{ $property->building_nick_name }} · Multiple units</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('units.create', ['property_id' => $property->id]) }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Add unit</a>
            <a href="{{ route('property-details.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                    <th class="px-3 py-2 text-left font-semibold">Landlord</th>
                    <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                    <th class="px-3 py-2 text-left font-semibold">Status</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($property->units as $unit)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $unit->unit_custom_id ? $unit->rentalIdLabel() : '—' }}</td>
                        <td class="px-3 py-3">{{ $unit->landlord->displayName() }}</td>
                        <td class="px-3 py-3">{{ $unit->tenant?->displayName() ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $unit->leaseStatusLabel() }}</td>
                        <td class="px-3 py-3 text-right space-x-3">
                            <a href="{{ route('units.show', $unit) }}" class="font-medium text-brand-hover hover:underline">View</a>
                            <a href="{{ route('units.edit', $unit) }}" class="font-medium text-slate-700 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">No units yet. Add the first unit for this building.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
