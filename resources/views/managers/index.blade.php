@extends('layouts.app')

@section('title', 'Managers')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Managers</h1>
        <p class="text-sm text-slate-600">Your manager list starts empty — add the people who appear on invoices for each lease ID.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('managers.store') }}" class="mb-8 grid gap-3 rounded-lg bg-slate-50 p-4 md:grid-cols-2 lg:grid-cols-5">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Name *</label>
            <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Address</label>
            <input name="address" value="{{ old('address') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Tel num</label>
            <input name="telephone" value="{{ old('telephone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Note</label>
            <input name="note" value="{{ old('note') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div class="flex items-end">
            <button class="w-full rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add manager</button>
        </div>
    </form>

    <div class="space-y-3">
        @forelse($managers as $manager)
            <div class="rounded-lg border border-slate-200 p-3">
                <form method="POST" action="{{ route('managers.update', $manager) }}" class="grid gap-2 md:grid-cols-5">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ old('name', $manager->name) }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="address" value="{{ old('address', $manager->address) }}" placeholder="Address" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="telephone" value="{{ old('telephone', $manager->telephone) }}" placeholder="Tel num" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="note" value="{{ old('note', $manager->note) }}" placeholder="Note" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
                </form>
                <form method="POST" action="{{ route('managers.destroy', $manager) }}" class="mt-2" onsubmit="return confirm('Delete this manager?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-medium text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        @empty
            <p class="py-6 text-center text-slate-500">No managers yet.</p>
        @endforelse
    </div>
</div>
@endsection
