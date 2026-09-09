@extends('layouts.app')

@section('title', 'Utility profiles')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Utility profiles</h1>
        <p class="text-sm text-slate-600">
            Name a tariff set such as Capetown 2025, then assign it to each lease ID. A profile can be used by many lease IDs or just one, and you can change it during a lease.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('utility-profiles.store') }}" class="mb-6 flex gap-2">
        @csrf
        <input name="name" required maxlength="100" placeholder="Add profile, e.g. Capetown 2025" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Add</button>
    </form>

    <div class="space-y-2">
        @forelse($profiles as $profile)
            <div class="rounded-lg border border-slate-200 p-3">
                <form method="POST" action="{{ route('utility-profiles.update', $profile) }}" class="flex gap-2">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $profile->name }}" required maxlength="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
                </form>
                <p class="mt-2 text-xs text-slate-500">
                    {{ $profile->utility_types_count }} {{ \Illuminate\Support\Str::plural('utility', $profile->utility_types_count) }}
                    · {{ $profile->unit_leases_count }} {{ \Illuminate\Support\Str::plural('lease ID', $profile->unit_leases_count) }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <a href="{{ route('utility-profiles.show', $profile) }}" class="text-sm font-medium text-slate-600 hover:underline">Configure utilities</a>
                    <form method="POST" action="{{ route('utility-profiles.destroy', $profile) }}" onsubmit="return confirm('Delete this profile?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm font-medium text-red-600 hover:underline" @disabled(! $profile->canBeDeleted())>Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">Select an active rental portfolio to manage utility profiles.</p>
        @endforelse
    </div>
</div>
@endsection
