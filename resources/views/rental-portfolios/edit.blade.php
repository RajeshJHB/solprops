@extends('layouts.app')

@section('title', 'Edit rental portfolio')

@section('content')
@php
    $selectedLeaseIds = collect(old('unit_lease_ids', $portfolio->unitLeases->pluck('id')->all()))->map(fn ($id) => (int) $id);
    $selectedUserId = old('user_id', $portfolio->users->first()?->id);
@endphp
<div class="mx-auto max-w-5xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Edit rental portfolio</h1>
        <p class="mt-1 text-sm text-slate-600">Update the name, rental ID selection, or allocated user.</p>
    </div>

    <form method="POST" action="{{ route('rental-portfolios.update', $portfolio) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Portfolio name *</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $portfolio->name) }}"
                    required
                    maxlength="100"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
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
                        <option value="{{ $user->id }}" @selected((string) $selectedUserId === (string) $user->id)>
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
            <label class="mb-2 block text-sm font-medium">All rental IDs *</label>
            <div class="max-h-[28rem] overflow-x-auto overflow-y-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="sticky top-0 bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold"></th>
                            <th class="px-3 py-2 text-left font-semibold">Rental ID</th>
                            <th class="px-3 py-2 text-left font-semibold">Workspace</th>
                            <th class="px-3 py-2 text-left font-semibold">Property</th>
                            <th class="px-3 py-2 text-left font-semibold">Unit</th>
                            <th class="px-3 py-2 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($leases as $lease)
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
                                <td class="px-3 py-2">{{ $lease->leaseStatusLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @error('unit_lease_ids')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save changes</button>
            <a href="{{ route('rental-portfolios.show', $portfolio) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
</div>
@endsection
