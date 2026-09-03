@extends('layouts.app')

@section('title', 'Buildings')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Buildings</h1>
            <p class="text-sm text-slate-600">
                @if(!empty($isRoleManager))
                    Viewing all properties across every workspace.
                @elseif($portfolio)
                    Licence:
                    @if($portfolio->isUnlimited())
                        unlimited active rental IDs
                    @else
                        {{ $portfolio->activeRentalCount() }} / {{ $portfolio->max_properties }} active rental IDs
                    @endif
                @else
                    Select an active rental portfolio to manage properties.
                @endif
            </p>
        </div>
        @if($portfolio)
            <a href="{{ route('properties.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add property</a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Nick name</th>
                    <th class="px-3 py-2 text-left font-semibold">Building</th>
                    <th class="px-3 py-2 text-left font-semibold">Units</th>
                    <th class="px-3 py-2 text-left font-semibold">Config</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($properties as $property)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $property->building_nick_name }}</td>
                        <td class="px-3 py-3">{{ $property->building_name }}</td>
                        <td class="px-3 py-3">{{ $property->units_count }}</td>
                        <td class="px-3 py-3">{{ $property->unit_configuration->label() }}</td>
                        <td class="px-3 py-3 text-right">
                            <a href="{{ route('properties.show', $property) }}" class="font-medium text-brand-hover hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">No properties yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
