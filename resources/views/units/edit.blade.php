@extends('layouts.app')

@section('title', 'Edit unit')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-2 text-2xl font-bold text-slate-900">
            {{ $unit->property->unit_configuration === \App\Enums\UnitConfiguration::Single ? 'Single unit details' : 'Edit unit' }}
        </h1>
        <p class="mb-6 text-sm text-slate-600">{{ $unit->property->building_name }} ({{ $unit->property->building_nick_name }})</p>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('units.update', $unit) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            @include('units._form', [
                'unit' => $unit,
                'lockProperty' => true,
                'property' => $unit->property,
                'backUrl' => route('property-details.show', $unit->property),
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

    <form id="delete-unit" method="POST" action="{{ route('units.destroy', $unit) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>

@include('units.partials.lease-document-preview-modal')
@endsection
