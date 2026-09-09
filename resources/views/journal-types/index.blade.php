@extends('layouts.app')

@section('title', $kind->pageTitle())

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">
            @if($kind === \App\Enums\JournalKind::Utility && ! empty($profile))
                {{ $profile->name }}
            @else
                {{ $kind->pageTitle() }}
            @endif
        </h1>
        <p class="text-sm text-slate-600">
            @if($kind === \App\Enums\JournalKind::Utility && ! empty($profile))
                These utilities and tariffs apply when a lease ID uses this profile.
            @else
                These names appear on the invoice entry screen under Finance.
            @endif
        </p>
        @if($kind === \App\Enums\JournalKind::Utility && ! empty($profile))
            <a href="{{ route('utility-profiles.index') }}" class="mt-3 inline-block text-sm font-medium text-slate-600 hover:underline">Back to utility profiles</a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('journal-types.store') }}" class="mb-6 flex gap-2">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind->value }}">
        @if($kind === \App\Enums\JournalKind::Utility && ! empty($profile))
            <input type="hidden" name="utility_profile_id" value="{{ $profile->id }}">
        @endif
        <input name="name" required placeholder="Add type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Add</button>
    </form>

    <div class="space-y-2">
        @forelse($types as $type)
            <div class="rounded-lg border border-slate-200 p-3">
                <form method="POST" action="{{ route('journal-types.update', $type) }}" class="flex gap-2">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $type->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
                </form>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <form method="POST" action="{{ route('journal-types.destroy', $type) }}" onsubmit="return confirm('Delete this type?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm font-medium text-red-600 hover:underline">Delete</button>
                    </form>
                    @if($kind === \App\Enums\JournalKind::Utility)
                        <a href="{{ route('journal-types.configure', $type) }}" class="text-sm font-medium text-slate-600 hover:underline">Configure</a>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">
                @if($kind === \App\Enums\JournalKind::Utility && ! empty($profile))
                    Add a utility to this profile, or go back and create a profile first.
                @else
                    Select an active rental portfolio to manage types.
                @endif
            </p>
        @endforelse
    </div>
</div>
@endsection
