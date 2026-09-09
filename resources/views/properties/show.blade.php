@extends('layouts.app')

@section('title', $property->building_name)

@section('content')
<div class="mx-auto max-w-2xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $property->building_name }}</h1>
            <p class="text-sm text-slate-600">{{ $property->building_nick_name }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('properties.edit', $property) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
            <a href="{{ route('properties.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <dl class="text-sm">
        <dt class="text-slate-500">Main address</dt>
        <dd class="mt-1 font-medium text-slate-800">{{ $property->building_address ?: 'No address set.' }}</dd>
    </dl>
</div>
@endsection
