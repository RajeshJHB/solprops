@extends('layouts.app')

@section('title', 'Add property')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Add property</h1>
        <p class="mt-1 text-sm text-slate-600">
            Choose a building first. Its address is copied into Main address. A placeholder lease ID is created automatically.
        </p>
    </div>

    @if($buildings->isEmpty())
        <p class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Add a building before you can add a property.
            <a href="{{ route('properties.create') }}" class="font-medium underline">Add building</a>
        </p>
    @else
        @include('property-details.partials.create-form', [
            'cancelUrl' => route('property-details.index'),
        ])
    @endif
</div>
@endsection
