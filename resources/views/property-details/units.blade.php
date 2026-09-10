@extends('layouts.app')

@section('title', $property->building_name.' units')

@section('content')
@php
    $units = $units ?? $property->units;
@endphp
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $property->building_name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $property->building_nick_name }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Properties in this building. Physical details are edited from the Properties list.
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('property-details.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Add property</a>
            <a href="{{ route('property-details.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Property Name</th>
                    <th class="px-3 py-2 text-left font-semibold">Billing Ref</th>
                    <th class="px-3 py-2 text-left font-semibold">Lease ID</th>
                    <th class="px-3 py-2 text-left font-semibold">Landlord</th>
                    <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                    <th class="px-3 py-2 text-left font-semibold">Status</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($units as $unit)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $unit->displayName() }}</td>
                        <td class="px-3 py-3">{{ $unit->unit_address ?: '—' }}</td>
                        <td class="px-3 py-3 font-mono">{{ $unit->rentalIdDisplayLabel() }}</td>
                        <td class="px-3 py-3">{{ $unit->landlord?->displayName() ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $unit->tenant?->displayName() ?: 'Vacant' }}</td>
                        <td class="px-3 py-3">
                            @php
                                $status = $unit->currentLeaseStatus();
                                $statusClasses = match ($status) {
                                    'active' => 'bg-emerald-100 text-emerald-800',
                                    'expired' => 'bg-red-100 text-red-800',
                                    'upcoming' => 'bg-amber-100 text-amber-800',
                                    default => 'bg-slate-200 text-slate-700',
                                };
                            @endphp
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClasses }}">
                                {{ $unit->leaseStatusLabel() }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-right space-x-3">
                            <a href="{{ route('units.edit', $unit) }}" class="font-medium text-slate-700 hover:underline">Lease</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">No units yet. Add the first unit for this building.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
