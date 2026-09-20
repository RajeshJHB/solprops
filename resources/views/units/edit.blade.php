@extends('layouts.app')

@section('title', 'Edit unit')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        @php
            $headerStatus = $unit->currentLeaseStatus();
            $headerStatusLabel = $unit->leaseStatusLabel();
            $headerStatusClasses = match ($headerStatus) {
                'active' => 'bg-emerald-100 text-emerald-800',
                'expired' => 'bg-red-100 text-red-800',
                'upcoming' => 'bg-amber-100 text-amber-800',
                default => 'bg-slate-200 text-slate-700',
            };
        @endphp
        <div class="mb-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900">
                {{ $unit->displayName() }}
            </h1>
            <span
                data-rental-status
                data-status="{{ $headerStatus }}"
                class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $headerStatusClasses }}"
            >
                {{ $headerStatusLabel }}
            </span>
        </div>
        <p class="mb-6 text-sm text-slate-600">
            {{ $unit->buildingName() }} ({{ $unit->buildingNickName() }})
            · {{ $unit->rentalIdLabel() }}
            · Lease status: {{ $headerStatusLabel }}
        </p>

        @include('units.partials.existing-active-lease')

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
        @endif

        <form id="deactivate-lease" method="POST" action="{{ route('units.deactivate', $unit) }}" class="hidden">
            @csrf
            @if($from ?? null)
                <input type="hidden" name="from" value="{{ $from }}">
            @endif
            <input type="hidden" name="lease_deactivated_on" id="deactivate-lease-date" value="">
            <input type="hidden" name="lease_end_reason" id="deactivate-lease-reason" value="">
            <input type="hidden" name="premature_confirmed" id="deactivate-premature-confirmed" value="0">
        </form>

        <form id="delete-lease" method="POST" action="{{ route('units.delete-lease', $unit) }}" class="hidden">
            @csrf
            @if($from ?? null)
                <input type="hidden" name="from" value="{{ $from }}">
            @endif
        </form>

        <form method="POST" action="{{ route('units.update', $unit) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            @if($from ?? null)
                <input type="hidden" name="from" value="{{ $from }}">
            @endif
            @include('units._form', [
                'unit' => $unit,
                'lease' => $lease ?? $unit->currentLease(),
                'lockProperty' => true,
                'property' => $unit->property,
                'leaseMode' => $leaseMode ?? 'view',
                'from' => $from ?? null,
                'backUrl' => $backUrl ?? route('property-details.index'),
                'backLabel' => 'Back',
            ])
        </form>
    </div>

    @foreach($unit->leaseDocuments as $document)
        <form
            id="remove-lease-document-{{ $document->id }}"
            method="POST"
            action="{{ route('units.lease-documents.destroy', [$unit, $document]) }}"
            class="hidden"
        >
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    <form id="start-new-lease" method="POST" action="{{ route('units.start-new-lease', $unit) }}" class="hidden">
        @csrf
        @if($from ?? null)
            <input type="hidden" name="from" value="{{ $from }}">
        @endif
    </form>
</div>

@include('units.partials.lease-document-preview-modal')
@endsection
