@extends('layouts.app')

@section('title', 'Banks')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Banks</h1>
        <p class="text-sm text-slate-600">Your bank list starts empty — add banks your landlords use.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('banks.store') }}" class="mb-8 grid gap-3 rounded-lg bg-slate-50 p-4 md:grid-cols-2 lg:grid-cols-5">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Name *</label>
            <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Branch code</label>
            <input name="branch_code" value="{{ old('branch_code') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">SWIFT code</label>
            <input name="swift_code" value="{{ old('swift_code') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Note</label>
            <input name="note" value="{{ old('note') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        </div>
        <div class="flex items-end">
            <button class="w-full rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add bank</button>
        </div>
    </form>

    <div class="space-y-3">
        @forelse($banks as $bank)
            <div class="rounded-lg border border-slate-200 p-3">
                <form method="POST" action="{{ route('banks.update', $bank) }}" class="grid gap-2 md:grid-cols-5">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ old('name', $bank->name) }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="branch_code" value="{{ old('branch_code', $bank->branch_code) }}" placeholder="Branch" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="swift_code" value="{{ old('swift_code', $bank->swift_code) }}" placeholder="SWIFT" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input name="note" value="{{ old('note', $bank->note) }}" placeholder="Note" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
                </form>
                <form method="POST" action="{{ route('banks.destroy', $bank) }}" class="mt-2" onsubmit="return confirm('Delete this bank?')">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-medium text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        @empty
            <p class="py-6 text-center text-slate-500">No banks yet.</p>
        @endforelse
    </div>
</div>
@endsection
