@extends('layouts.app')

@section('title', 'Edit landlord')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Edit landlord</h1>
    <form method="POST" action="{{ route('landlords.update', $landlord) }}" class="space-y-4" data-landlord-form>
        @csrf
        @method('PUT')
        @include('landlords._form', ['landlord' => $landlord])
        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('landlords.show', $landlord) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
    <form method="POST" action="{{ route('landlords.destroy', $landlord) }}" class="mt-8 border-t border-slate-100 pt-6" onsubmit="return confirm('Delete this landlord?')">
        @csrf
        @method('DELETE')
        <button class="text-sm font-medium text-red-600 hover:underline">Delete landlord</button>
    </form>
</div>
@endsection
