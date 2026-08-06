@extends('layouts.app')

@section('title', 'Rental portfolios')

@section('content')
@php
    $selectedLeaseIds = collect(old('unit_lease_ids', []))->map(fn ($id) => (int) $id);
@endphp
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Rental portfolios</h1>
            <p class="mt-1 text-sm text-slate-600">
                Select any rental IDs, give the portfolio a unique name, and allocate it to a user.
            </p>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('rental-portfolios.store') }}" class="space-y-6">
            @csrf

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Portfolio name *</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Unique portfolio name"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Allocate to user *</label>
                    <select name="user_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Select user…</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-sm font-medium">All rental IDs *</label>
                    <span class="text-xs text-slate-500">{{ $leases->count() }} total</span>
                </div>
                <div class="max-h-[28rem] overflow-x-auto overflow-y-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="sticky top-0 bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold"></th>
                                <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                                <th class="px-3 py-2 text-left font-semibold">Workspace</th>
                                <th class="px-3 py-2 text-left font-semibold">Property</th>
                                <th class="px-3 py-2 text-left font-semibold">Unit</th>
                                <th class="px-3 py-2 text-left font-semibold">Tenant</th>
                                <th class="px-3 py-2 text-left font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($leases as $lease)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2">
                                        <input
                                            type="checkbox"
                                            name="unit_lease_ids[]"
                                            value="{{ $lease->id }}"
                                            @checked($selectedLeaseIds->contains($lease->id))
                                        >
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2 font-mono font-medium">{{ $lease->rentalIdLabel() }}</td>
                                    <td class="px-3 py-2">{{ $lease->propertyManager?->nickname ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ $lease->property->building_nick_name }}</td>
                                    <td class="px-3 py-2">{{ $lease->unitDisplayName() }}</td>
                                    <td class="px-3 py-2">{{ $lease->tenant?->displayName() ?: 'Vacant' }}</td>
                                    <td class="px-3 py-2">{{ $lease->leaseStatusLabel() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-3 py-8 text-center text-slate-500">No rental IDs yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @error('unit_lease_ids')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                @error('unit_lease_ids.*')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">
                Create portfolio
            </button>
        </form>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">Existing portfolios</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Name</th>
                        <th class="px-3 py-2 text-left font-semibold">Rental IDs</th>
                        <th class="px-3 py-2 text-left font-semibold">Allocated user</th>
                        <th class="px-3 py-2 text-left font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($portfolios as $portfolio)
                        <tr>
                            <td class="px-3 py-3 font-medium">{{ $portfolio->name }}</td>
                            <td class="px-3 py-3">{{ $portfolio->unit_leases_count }}</td>
                            <td class="px-3 py-3">
                                @forelse($portfolio->users as $assigned)
                                    <div>{{ $assigned->name }}</div>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </td>
                            <td class="px-3 py-3 text-right space-x-3">
                                <a href="{{ route('rental-portfolios.show', $portfolio) }}" class="font-medium text-brand-hover hover:underline">Open</a>
                                <a href="{{ route('rental-portfolios.edit', $portfolio) }}" class="font-medium text-slate-700 hover:underline">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-8 text-center text-slate-500">No portfolios created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
