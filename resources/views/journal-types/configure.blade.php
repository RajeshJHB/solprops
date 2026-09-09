@extends('layouts.app')

@section('title', 'Configure '.$type->name)

@section('content')
<div class="mx-auto max-w-4xl rounded-lg border border-slate-200 bg-white p-6" data-utility-tariff-form>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Configure {{ $type->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                Enter the top of each block in kWh, as on the tariff sheet (500, 1000, 2000, 3000).
                Leave the last band blank for usage above that. If the rate is in cents, set the band factor to 0.01.
            </p>
        </div>
        <a href="{{ $profile ? route('utility-profiles.show', $profile) : route('utility-profiles.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back to {{ $profile?->name ?: 'utility profiles' }}</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('journal-types.tariff.update', $type) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 md:grid-cols-2">
            <div>
                <label for="tax_rate" class="mb-1 block text-sm font-medium">Tax rate</label>
                <input id="tax_rate" type="text" inputmode="decimal" name="tax_rate" value="{{ old('tax_rate', $type->calculation_factor) }}" required data-tariff-tax-rate class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 text-sm font-medium">
                    <input type="hidden" name="include_tax" value="0">
                    <input type="checkbox" name="include_tax" value="1" @checked(old('include_tax', $type->include_tax)) data-include-tax class="rounded border-slate-300">
                    Include tax in the calculated total
                </label>
            </div>
        </div>

        <div class="overflow-x-auto rounded-lg border border-slate-200">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-100 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                            <th class="px-3 py-2">Band</th>
                            <th class="px-3 py-2">Range</th>
                            <th class="px-3 py-2">Up to (kWh)</th>
                            <th class="px-3 py-2">Cost per unit</th>
                            <th class="px-3 py-2">Factor</th>
                    </tr>
                </thead>
                <tbody data-tariff-bands class="divide-y divide-slate-100">
                    @foreach($bands as $index => $band)
                        @include('journal-types.partials.tariff-band-row', ['index' => $index, 'band' => $band])
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap gap-4">
            <button type="button" data-add-band class="text-sm font-medium text-slate-600 hover:underline">Add band</button>
            <button type="button" data-remove-band class="text-sm font-medium text-red-600 hover:underline">Remove last band</button>
        </div>

        <div class="grid gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 md:grid-cols-2">
            <div>
                <label for="preview_usage" class="mb-1 block text-sm font-medium">Try usage</label>
                <input id="preview_usage" type="number" step="any" min="0" value="" data-tariff-preview-usage class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <p class="mb-1 text-sm font-medium">Calculated</p>
                <p class="rounded-lg bg-white px-3 py-2 text-sm font-semibold" data-tariff-preview-cost>0.00</p>
            </div>
        </div>

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save calculation</button>
            <a href="{{ $profile ? route('utility-profiles.show', $profile) : route('utility-profiles.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>

    <template data-tariff-band-template>
        @include('journal-types.partials.tariff-band-row', ['index' => '__INDEX__', 'band' => []])
    </template>
</div>
@endsection
