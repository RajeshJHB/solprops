@extends('layouts.app')

@section('title', 'Property Details')

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">Property Details</h1>
        <p class="mt-1 text-sm text-slate-600">
            Browse buildings and lease status. Single-unit buildings open the lease directly. Multiple-unit buildings show every unit in a list.
        </p>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">Single-unit properties</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Nick name</th>
                        <th class="px-3 py-2 text-left font-semibold">Building</th>
                        <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                        <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                        <th class="px-3 py-2 text-left font-semibold">Status</th>
                        <th class="px-3 py-2 text-left font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($singleUnitProperties as $property)
                        @php
                            $unit = $property->units->first();
                        @endphp
                        <tr>
                            <td class="px-3 py-3 font-medium">{{ $property->building_nick_name }}</td>
                            <td class="px-3 py-3">{{ $property->building_name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $unit && $unit->unit_custom_id ? $unit->rentalIdLabel() : '—' }}</td>
                            <td class="px-3 py-3">{{ $unit?->tenant?->displayName() ?: ($unit ? 'Vacant' : '—') }}</td>
                            <td class="px-3 py-3">{{ $unit ? $unit->leaseStatusLabel() : '—' }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('property-details.show', $property) }}" class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No single-unit properties.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">Multiple-unit properties</h2>
        <div class="space-y-6">
            @forelse($multipleUnitProperties as $property)
                <div class="rounded-lg border border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $property->building_nick_name }}</p>
                            <p class="text-sm text-slate-600">{{ $property->building_name }} · {{ $property->units_count }} {{ $property->units_count === 1 ? 'unit' : 'units' }}</p>
                        </div>
                        <a href="{{ route('property-details.show', $property) }}" class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover">View units</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-white">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Unit name</th>
                                    <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                                    <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                                    <th class="px-3 py-2 text-left font-semibold">Status</th>
                                    <th class="px-3 py-2 text-left font-semibold"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($property->units as $unit)
                                    <tr>
                                        <td class="px-3 py-3 font-medium">{{ $unit->displayName() }}</td>
                                        <td class="px-3 py-3 font-mono">{{ $unit->unit_custom_id ? $unit->rentalIdLabel() : '—' }}</td>
                                        <td class="px-3 py-3">{{ $unit->tenant?->displayName() ?: 'Vacant' }}</td>
                                        <td class="px-3 py-3">{{ $unit->leaseStatusLabel() }}</td>
                                        <td class="px-3 py-3 text-right space-x-3">
                                            <a href="{{ route('units.show', $unit) }}" class="font-medium text-brand-hover hover:underline">View</a>
                                            <a href="{{ route('units.edit', $unit) }}" class="font-medium text-slate-700 hover:underline">Lease</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-6 text-center text-slate-500">No units yet for this building.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">No multiple-unit properties.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
