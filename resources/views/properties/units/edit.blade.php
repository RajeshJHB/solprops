@extends('layouts.app')

@php
    $isSingleUnit = $property->unit_configuration === \App\Enums\UnitConfiguration::Single;
@endphp
@section('title', ($isSingleUnit ? 'Edit Details' : 'Edit unit').' — '.$unit->displayName())

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">{{ $isSingleUnit ? 'Edit Details' : 'Edit unit' }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $property->building_name }} ({{ $property->building_nick_name }})
            · {{ $unit->displayName() }}
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('properties.units.update', [$property, $unit]) }}" class="space-y-6">
        @csrf
        @method('PUT')

        @include('units.partials.physical-fields', [
            'unit' => $unit,
            'nested' => false,
            'lockAddress' => true,
        ])

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save unit</button>
            <a href="{{ route('properties.show', $property) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            @php
                $deletesProperty = $unit->deletingWouldRemoveProperty();
                $deleteConfirm = $deletesProperty
                    ? 'This is the last unit, so the property will also be deleted. Related rental IDs will be kept with status Deleted Prop. Continue?'
                    : 'Delete this unit? Related rental IDs will be kept with status Deleted Prop.';
            @endphp
            <button
                type="submit"
                form="delete-unit"
                class="rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50"
                onclick="return confirm({{ \Illuminate\Support\Js::from($deleteConfirm) }})"
            >
                Delete unit
            </button>
        </div>
    </form>

    <form id="delete-unit" method="POST" action="{{ route('units.destroy', $unit) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
</div>
@endsection
