@extends('layouts.app')

@section('title', 'Add property')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Add property</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $property->building_name }} ({{ $property->building_nick_name }})
            · Physical details only. A placeholder lease ID is created automatically.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    @include('property-details.partials.create-form', [
            'cancelUrl' => route('property-details.index'),
    ])
</div>
@endsection
