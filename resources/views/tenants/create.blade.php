@extends('layouts.app')

@section('title', 'Add tenant')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Add tenant</h1>
    <form method="POST" action="{{ route('tenants.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @include('tenants._form')
        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('tenants.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
</div>
@endsection
