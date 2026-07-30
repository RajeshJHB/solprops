@extends('layouts.app')

@section('title', 'Property Details')

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">Property Details</h1>
        <p class="mt-1 text-sm text-slate-600">Open Details to configure units for each building.</p>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">Single-unit properties</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Nick name</th>
                        <th class="px-3 py-2 text-left font-semibold">Building</th>
                        <th class="px-3 py-2 text-left font-semibold">Unit set up</th>
                        <th class="px-3 py-2 text-left font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($singleUnitProperties as $property)
                        <tr>
                            <td class="px-3 py-3 font-medium">{{ $property->building_nick_name }}</td>
                            <td class="px-3 py-3">{{ $property->building_name }}</td>
                            <td class="px-3 py-3">{{ $property->units_count > 0 ? 'Yes' : 'Not yet' }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('property-details.show', $property) }}" class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">No single-unit properties.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-slate-900">Multiple-unit properties</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Nick name</th>
                        <th class="px-3 py-2 text-left font-semibold">Building</th>
                        <th class="px-3 py-2 text-left font-semibold">Units</th>
                        <th class="px-3 py-2 text-left font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($multipleUnitProperties as $property)
                        <tr>
                            <td class="px-3 py-3 font-medium">{{ $property->building_nick_name }}</td>
                            <td class="px-3 py-3">{{ $property->building_name }}</td>
                            <td class="px-3 py-3">{{ $property->units_count }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('property-details.show', $property) }}" class="rounded-lg bg-brand px-3 py-1.5 text-sm font-semibold hover:bg-brand-hover">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">No multiple-unit properties.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
