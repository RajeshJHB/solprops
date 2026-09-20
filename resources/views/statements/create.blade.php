@extends('layouts.app')

@section('title', 'Statements')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Statements</h1>
        <p class="mt-1 text-sm text-slate-600">
            Choose a lease ID and statement period, then generate a statement of account.
        </p>
    </div>

    @if($leases->isEmpty() && $status === 'active')
        <p class="mt-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
            No active lease IDs in this portfolio. Switch to inactive, or select a portfolio that includes lease IDs.
        </p>
    @endif

    <form method="GET" action="{{ route('statements.create') }}" class="mt-6 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 md:grid-cols-3">
        <input type="hidden" name="start_date" value="{{ $startDate }}">
        <input type="hidden" name="end_date" value="{{ $endDate }}">
        <div>
            <p class="mb-1 text-sm font-medium">Rental status</p>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="active" @checked($status === 'active') onchange="this.form.submit()">
                    Active
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="inactive" @checked($status === 'inactive') onchange="this.form.submit()">
                    Inactive
                </label>
                <label class="inline-flex items-center gap-2">
                    <input type="radio" name="status" value="all" @checked($status === 'all') onchange="this.form.submit()">
                    All
                </label>
            </div>
        </div>
        <div class="md:col-span-2">
            <label for="unit_lease_id" class="mb-1 block text-sm font-medium">Lease ID *</label>
            <select
                id="unit_lease_id"
                name="unit_lease_id"
                onchange="this.form.submit()"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
            >
                <option value="">— Select a lease ID —</option>
                @foreach($leases as $lease)
                    <option value="{{ $lease->id }}" @selected((int) $selectedLease?->id === (int) $lease->id)>
                        {{ $lease->invoiceLeaseOptionLabel() }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    @if($selectedLease)
        <form method="GET" action="{{ route('statements.show') }}" class="mt-6 space-y-4">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="unit_lease_id" value="{{ $selectedLease->id }}">

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="start_date" class="mb-1 block text-sm font-medium">Start date *</label>
                    <input
                        id="start_date"
                        type="date"
                        name="start_date"
                        value="{{ old('start_date', $startDate) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                    >
                </div>
                <div>
                    <label for="end_date" class="mb-1 block text-sm font-medium">End date *</label>
                    <input
                        id="end_date"
                        type="date"
                        name="end_date"
                        value="{{ old('end_date', $endDate) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                    >
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">
                    View statement
                </button>
            </div>
        </form>
    @endif
</div>
@endsection
