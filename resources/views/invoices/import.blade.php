@extends('layouts.app')

@section('title', 'Import invoices — '.$lease->rentalIdLabel())

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">Import invoices</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $lease->rentalIdLabel() }}
            · {{ $lease->propertyNickName() ?: '—' }}
            · {{ $lease->unitDisplayName() }}
            · {{ $lease->occupantLabel() }}
        </p>
        <p class="mt-3 text-sm text-slate-600">
            Upload an Excel .xlsx export with one invoice per column and field names in column A.
            SolProps will post those invoices onto this lease ID and assign new sequential invoice numbers.
            The previous system’s invoice numbers are stored on each invoice as a note.
        </p>

        @if(session('error'))
            <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
        @endif
        @if($errors->has('spreadsheet'))
            <div class="mt-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $errors->first('spreadsheet') }}</div>
        @endif

        <form
            method="POST"
            action="{{ route('property-details.rental-ids.invoices.import.store', $lease) }}"
            enctype="multipart/form-data"
            class="mt-6 space-y-4"
        >
            @csrf
            @if($from)
                <input type="hidden" name="from" value="{{ $from }}">
            @endif

            <div>
                <label for="spreadsheet" class="mb-1 block text-sm font-medium">Excel file *</label>
                <input
                    id="spreadsheet"
                    type="file"
                    name="spreadsheet"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    required
                    class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-900 hover:file:bg-brand-hover"
                >
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Import</button>
                <a
                    href="{{ $from === \App\Support\LeaseScreenReturn::RENTAL_IDS ? route('property-details.rental-ids') : ($lease->isCurrentOnUnit() && $lease->unit ? route('units.edit', ['unit' => $lease->unit, 'from' => $from]) : route('property-details.rental-ids.edit', $lease)) }}"
                    class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
