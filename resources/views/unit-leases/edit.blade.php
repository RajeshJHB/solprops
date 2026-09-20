@extends('layouts.app')

@section('title', $lease->rentalIdLabel())

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        @php
            $headerStatus = $lease->currentLeaseStatus();
            $headerStatusLabel = $lease->leaseStatusLabel();
            $headerStatusClasses = match ($headerStatus) {
                'active' => 'bg-emerald-100 text-emerald-800',
                'expired' => 'bg-red-100 text-red-800',
                'upcoming' => 'bg-amber-100 text-amber-800',
                'deleted_prop' => 'bg-slate-200 text-slate-700',
                default => 'bg-slate-200 text-slate-700',
            };
        @endphp
        <div class="mb-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900">{{ $lease->rentalIdLabel() }}</h1>
            <span
                data-rental-status
                data-status="{{ $headerStatus }}"
                class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $headerStatusClasses }}"
            >
                {{ $headerStatusLabel }}
            </span>
        </div>
        <p class="mb-6 text-sm text-slate-600">
            {{ $lease->propertyBuildingName() ?: $lease->propertyNickName() }}
            ({{ $lease->propertyNickName() }})
            · {{ $lease->unitDisplayName() }}
        </p>

        @include('units.partials.existing-active-lease')

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('property-details.rental-ids.update', $lease) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            @include('units._form', [
                'unit' => $unit,
                'lockProperty' => true,
                'property' => $property,
                'leaseMode' => $leaseMode ?? 'edit',
                'rentalRecordEdit' => true,
                'isCurrentRentalRecord' => $isCurrentRentalRecord,
                'canStartNewFromDeleted' => $canStartNewFromDeleted ?? false,
                'utilityProfileId' => $utilityProfileId,
                'archivedPropertyNick' => $lease->archived_property_nick_name,
                'archivedPropertyName' => $lease->archived_property_name,
                'from' => \App\Support\LeaseScreenReturn::RENTAL_IDS,
                'backUrl' => route('property-details.rental-ids'),
                'backLabel' => 'Back',
            ])
        </form>
    </div>

    @if($lease->property_deleted && $lease->unit?->exists)
        <form id="start-new-lease" method="POST" action="{{ route('units.start-new-lease', $lease->unit) }}" class="hidden">
            @csrf
            <input type="hidden" name="from" value="{{ \App\Support\LeaseScreenReturn::RENTAL_IDS }}">
            <input type="hidden" name="new_rental_id" value="1">
        </form>
    @endif

    @if($isCurrentRentalRecord && $unit->exists)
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
    @endif
</div>

@include('units.partials.lease-document-preview-modal')
@endsection
