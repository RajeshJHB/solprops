@extends('layouts.app')

@section('title', 'Property Details')

@php
    $sortLink = function (string $column, string $label) use ($sort, $direction): string {
        $nextDir = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
        $href = route('property-details.index', ['sort' => $column, 'dir' => $nextDir]);
        $marker = $sort === $column ? ($direction === 'asc' ? ' ↑' : ' ↓') : '';

        return '<a href="'.$href.'" class="hover:underline">'.$label.$marker.'</a>';
    };
@endphp

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Properties</h1>
        <p class="mt-1 text-sm text-slate-600">
            Rentable properties with lease status. Choose a building when adding a property.
        </p>
            </div>
            <a href="{{ route('property-details.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add property</a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
    @endif

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('building', 'Building') !!}</th>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('address', 'Main address') !!}</th>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('name', 'Property Name') !!}</th>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('rental', 'Lease ID') !!}</th>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('tenant', 'Tenant') !!}</th>
                        <th class="px-3 py-2 text-left font-semibold">{!! $sortLink('status', 'Status') !!}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($units as $unit)
                        <tr>
                            <td class="px-3 py-3">
                                <div class="font-medium text-slate-900">{{ $unit->buildingName() }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">({{ $unit->buildingNickName() }})</div>
                            </td>
                            <td class="px-3 py-3 whitespace-pre-line">{{ $unit->main_address ?: $unit->property?->building_address ?: '—' }}</td>
                            <td class="px-3 py-3 font-medium">
                                @if($unit->property)
                                    <a href="{{ route('properties.units.show', [$unit->property, $unit]) }}" class="font-medium text-brand-hover hover:underline">{{ $unit->displayName() }}</a>
                                @else
                                    {{ $unit->displayName() }}
                                @endif
                            </td>
                            <td class="px-3 py-3 font-mono">
                                <a href="{{ route('units.edit', $unit) }}" class="font-medium text-brand-hover hover:underline">{{ $unit->rentalIdDisplayLabel() }}</a>
                            </td>
                            <td class="px-3 py-3">{{ $unit->tenant?->displayName() ?: 'Vacant' }}</td>
                            <td class="px-3 py-3">{{ $unit->leaseStatusLabel() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No properties yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
