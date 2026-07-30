@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-2">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">SolProps</h1>
        <p class="text-sm font-medium text-brand-hover">Property Manager</p>
    </div>

    <div class="mt-6 mb-6">
        <h2 class="text-xl font-semibold text-slate-900">Welcome, {{ $user->name }}</h2>
        <p class="text-slate-600">{{ $user->email }}</p>
    </div>

    @if($user->propertyManager)
        <div class="mb-6 rounded-lg border border-cyan-100 bg-brand-soft p-4">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Your portfolio</h3>
            <p class="mt-1 text-lg font-semibold text-slate-900">{{ $user->propertyManager->nickname }}</p>
            <p class="mt-1 text-sm text-slate-600">
                Licence: {{ $user->propertyManager->licenceLabel() }}
                @if($user->propertyManager->isUnlimited())
                    — Unlimited properties
                @else
                    — Up to {{ $user->propertyManager->max_properties }} {{ $user->propertyManager->max_properties === 1 ? 'property' : 'properties' }}
                @endif
            </p>

            <form method="POST" action="{{ route('portfolio.nickname') }}" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf
                @method('PUT')
                <div>
                    <label for="nickname" class="mb-1 block text-xs font-medium text-slate-600">Portfolio nickname</label>
                    <input
                        type="text"
                        name="nickname"
                        id="nickname"
                        value="{{ old('nickname', $user->propertyManager->nickname) }}"
                        required
                        maxlength="100"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                    >
                </div>
                <button type="submit" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">
                    Update nickname
                </button>
            </form>
            @error('nickname')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="mb-6">
        <h2 class="mb-4 text-xl font-semibold text-slate-900">Your roles</h2>
        @if($roles->count() > 0)
            <ul class="list-inside list-disc space-y-2">
                @foreach($roles as $role)
                    <li class="text-slate-700">
                        <strong>Role_{{ $role->number }}</strong> — {{ $role->name }}
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-slate-600">You don't have any roles assigned yet.</p>
        @endif
    </div>
</div>
@endsection
