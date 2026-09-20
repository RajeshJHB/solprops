@php
    $importLease = $importLease ?? $lease ?? null;
    $importFrom = $importFrom ?? $from ?? null;
    $importClass = $importClass ?? 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100';
@endphp
@if($importLease)
    <a href="{{ route('property-details.rental-ids.invoices.import', \App\Support\LeaseScreenReturn::withQuery($importFrom, ['unitLease' => $importLease])) }}" class="{{ $importClass }}">Import</a>
@endif
