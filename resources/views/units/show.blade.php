@extends('layouts.app')

@section('title', $unit->rentalIdLabel())

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $unit->rentalIdLabel() }}</h1>
            <p class="text-sm text-slate-600">{{ $unit->property->building_name }} · {{ $unit->leaseStatusLabel() }}</p>
        </div>
        <a href="{{ route('units.edit', $unit) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <dl class="grid gap-3 text-sm md:grid-cols-2">
        <div><dt class="text-slate-500">Landlord</dt><dd>{{ $unit->landlord->displayName() }}</dd></div>
        <div><dt class="text-slate-500">Tenant</dt><dd>{{ $unit->tenant?->displayName() ?: 'Vacant' }}</dd></div>
        <div><dt class="text-slate-500">Bank account</dt><dd>{{ $unit->landlordBankAccount?->label() ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">Unit name</dt><dd>{{ $unit->unit_name ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">Address</dt><dd>{{ $unit->unit_address ?: '—' }}</dd></div>
        <div>
            <dt class="text-slate-500">Lease</dt>
            <dd>
                @if($unit->lease_deactivated)
                    Deactivated
                    @if($unit->lease_deactivated_on)
                        on {{ $unit->lease_deactivated_on->format('Y-m-d') }}
                    @endif
                @elseif($unit->month_to_month)
                    Month to month
                @elseif($unit->lease_start_date && $unit->lease_end_date)
                    {{ $unit->lease_start_date->format('Y-m-d') }} → {{ $unit->lease_end_date->format('Y-m-d') }}
                @else
                    —
                @endif
            </dd>
        </div>
        <div class="md:col-span-2">
            <dt class="text-slate-500">Lease documents</dt>
            <dd class="mt-1 space-y-2">
                @forelse($unit->leaseDocuments as $document)
                    <div class="flex flex-wrap items-center gap-3">
                        <span>{{ $document->original_name }}</span>
                        @if($document->canPreview())
                            <button
                                type="button"
                                class="text-brand-hover hover:underline"
                                data-unit-lease-preview
                                data-preview-url="{{ route('units.lease-documents.preview', [$unit, $document]) }}"
                                data-preview-kind="{{ $document->previewKind() }}"
                                data-preview-filename="{{ $document->original_name }}"
                                data-download-url="{{ route('units.lease-documents.download', [$unit, $document]) }}"
                            >
                                Preview
                            </button>
                        @endif
                        <a href="{{ route('units.lease-documents.download', [$unit, $document]) }}" class="text-brand-hover hover:underline">Download</a>
                    </div>
                @empty
                    —
                @endforelse
            </dd>
        </div>
        <div><dt class="text-slate-500">Size</dt><dd>{{ $unit->unit_size ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">Beds / baths</dt><dd>{{ $unit->bedrooms ?? '—' }} / {{ $unit->bathrooms ?? '—' }}</dd></div>
        <div class="md:col-span-2"><dt class="text-slate-500">Description</dt><dd>{{ $unit->description ?: '—' }}</dd></div>
    </dl>
</div>

@include('units.partials.lease-document-preview-modal')
@endsection
