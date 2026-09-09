@extends('layouts.app')

@section('title', 'View property — '.$unit->displayName())

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="mr-auto">
            <h1 class="text-2xl font-bold text-slate-900">View property</h1>
            <p class="mt-1 text-sm text-slate-600">
                {{ $property->building_name }} ({{ $property->building_nick_name }})
                · {{ $unit->displayName() }}
            </p>
        </div>
        <a href="{{ route('properties.units.edit', [$property, $unit]) }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
        <a href="{{ route('property-details.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="space-y-6">
        @include('units.partials.physical-fields', [
            'unit' => $unit,
            'nested' => false,
            'requireAddress' => true,
            'lockAddress' => false,
            'lockMainAddress' => true,
            'fieldsReadonly' => true,
        ])
    </div>
</div>
@endsection
