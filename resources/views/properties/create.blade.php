@extends('layouts.app')

@section('title', 'Add property')

@section('content')
<div class="mx-auto max-w-2xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-2 text-2xl font-bold text-slate-900">Add property</h1>
    @unless($canAdd)
        <p class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Licence limit reached. A Role Manager must upgrade your licence before you can add another property.</p>
    @endunless

    <form method="POST" action="{{ route('properties.store') }}" class="space-y-4">
        @csrf
        @include('properties._form')
        <div class="flex gap-3">
            <button @disabled(! $canAdd) class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50">Save</button>
            <a href="{{ route('properties.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
</div>
@endsection
