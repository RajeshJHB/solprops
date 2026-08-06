@extends('layouts.app')

@section('title', $tenant->displayName())

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $tenant->displayName() }}</h1>
                @if($tenant->company_name)
                    <p class="mt-1 text-sm text-slate-600">
                        Contact:
                        {{ \App\Support\PersonName::format($tenant->name, $tenant->surname, $tenant->middle_name, $tenant->title) }}
                    </p>
                @endif
            </div>
            <a href="{{ route('tenants.edit', $tenant) }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        @include('tenants.partials.details-readonly', ['tenant' => $tenant])

        <div class="mt-6">
            @include('tenants.partials.attachments-readonly', ['tenant' => $tenant])
        </div>

        <div class="mt-6">
            <h2 class="mb-2 text-sm font-semibold text-slate-700">Linked units</h2>
            <ul class="space-y-1 text-sm">
                @forelse($tenant->units as $unit)
                    <li>
                        <a href="{{ route('units.show', $unit) }}" class="text-brand-hover hover:underline">{{ $unit->displayName() }}</a>
                        @if($unit->unit_custom_id)
                            · {{ $unit->rentalIdLabel() }}
                        @endif
                        · {{ $unit->property->building_nick_name }}
                    </li>
                @empty
                    <li class="text-slate-500">Not linked to a unit yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @include('tenants.partials.people-sections', ['tenant' => $tenant, 'editable' => false])
</div>

@include('tenants.partials.attachment-preview-modal')
@endsection
