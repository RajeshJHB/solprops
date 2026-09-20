@extends('layouts.app')

@section('title', 'Buildings')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Buildings</h1>
            <p class="text-sm text-slate-600">
                @if(!empty($viewingAllWorkspaces))
                    Viewing all buildings across every workspace.
                @elseif($portfolio)
                    Licence:
                    @if(auth()->user()?->isUnlimited())
                        unlimited active lease IDs
                    @else
                        {{ $portfolio->activeRentalCount() }} / {{ auth()->user()?->max_active_lease_ids ?? $portfolio->max_properties }} active lease IDs
                    @endif
                @else
                    Select an active rental portfolio to manage buildings.
                @endif
            </p>
        </div>
        @if($portfolio)
            <a href="{{ route('properties.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add building</a>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Building name</th>
                    <th class="px-3 py-2 text-left font-semibold">Main address</th>
                    <th class="px-3 py-2 text-left font-semibold">Date created</th>
                    <th class="px-3 py-2 text-left font-semibold">Properties</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($properties as $property)
                    <tr>
                        <td class="px-3 py-3">
                            <div>
                                <a href="{{ route('properties.show', $property) }}" class="font-medium text-brand-hover hover:underline">{{ $property->building_name }}</a>
                            </div>
                            <div class="mt-0.5">
                                <a href="{{ route('properties.show', $property) }}" class="text-xs font-medium text-brand-hover hover:underline">({{ $property->building_nick_name }})</a>
                            </div>
                        </td>
                        <td class="px-3 py-3 whitespace-pre-line">{{ $property->building_address ?: '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ optional($property->created_at)->format('Y-m-d') ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $property->units_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">No buildings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
