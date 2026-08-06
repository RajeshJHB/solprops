@extends('layouts.app')

@section('title', 'Edit unit — '.$unit->displayName())

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Edit unit</h1>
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
        </div>
    </form>
</div>
@endsection
