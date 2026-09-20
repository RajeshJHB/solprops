@extends('layouts.app')

@section('title', 'Edit building — '.$property->building_name)

@section('content')
<div class="mx-auto max-w-2xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Edit building</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $property->building_name }} ({{ $property->building_nick_name }})
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('properties.update', $property) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('properties._form', ['property' => $property])

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('properties.show', $property) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
    <form method="POST" action="{{ route('properties.destroy', $property) }}" class="mt-8 border-t pt-6" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete this building and its properties? Related lease IDs will be kept with status Deleted.') }})">
        @csrf
        @method('DELETE')
        <button class="text-sm font-medium text-red-600 hover:underline">Delete building</button>
    </form>
</div>
@endsection
