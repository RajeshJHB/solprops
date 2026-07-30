@extends('layouts.app')

@section('title', 'Units')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Units</h1>
        <a href="{{ route('units.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Add unit</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Unit ID</th>
                    <th class="px-3 py-2 text-left font-semibold">Property</th>
                    <th class="px-3 py-2 text-left font-semibold">Landlord</th>
                    <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                    <th class="px-3 py-2 text-left font-semibold">Active</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($units as $unit)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $unit->unit_custom_id ? $unit->rentalIdLabel() : '—' }}</td>
                        <td class="px-3 py-3">{{ $unit->property->building_nick_name }}</td>
                        <td class="px-3 py-3">{{ $unit->landlord->displayName() }}</td>
                        <td class="px-3 py-3">{{ $unit->tenant?->displayName() ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $unit->rental_active ? 'Y' : 'N' }}</td>
                        <td class="px-3 py-3 text-right"><a href="{{ route('units.show', $unit) }}" class="font-medium text-brand-hover hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No units yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
