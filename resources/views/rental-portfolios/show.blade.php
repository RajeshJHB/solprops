@extends('layouts.app')

@section('title', $portfolio->name)

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $portfolio->name }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Allocated to:
                    @forelse($portfolio->users as $user)
                        {{ $user->name }} ({{ $user->email }})@if(! $loop->last), @endif
                    @empty
                        —
                    @endforelse
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('rental-portfolios.edit', $portfolio) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
                <a href="{{ route('rental-portfolios.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        <div class="mb-6">
            <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">Assigned users</h2>
            @forelse($portfolio->users as $user)
                <div class="text-sm text-slate-700">{{ $user->name }} <span class="text-slate-400">({{ $user->email }})</span></div>
            @empty
                <p class="text-sm text-slate-500">No users assigned.</p>
            @endforelse
        </div>

        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Rental IDs</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                        <th class="px-3 py-2 text-left font-semibold">Workspace</th>
                        <th class="px-3 py-2 text-left font-semibold">Property</th>
                        <th class="px-3 py-2 text-left font-semibold">Unit</th>
                        <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                        <th class="px-3 py-2 text-left font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($portfolio->unitLeases as $lease)
                        <tr>
                            <td class="px-3 py-3 font-mono font-medium">{{ $lease->rentalIdLabel() }}</td>
                            <td class="px-3 py-3">{{ $lease->propertyManager?->nickname ?: '—' }}</td>
                            <td class="px-3 py-3">{{ $lease->property->building_nick_name }}</td>
                            <td class="px-3 py-3">{{ $lease->unitDisplayName() }}</td>
                            <td class="px-3 py-3">{{ $lease->tenant?->displayName() ?: 'Vacant' }}</td>
                            <td class="px-3 py-3">{{ $lease->leaseStatusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
