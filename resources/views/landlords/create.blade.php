@extends('layouts.app')

@section('title', 'Add landlord')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Add landlord</h1>

    <form method="POST" action="{{ route('landlords.store') }}" class="space-y-4" data-landlord-form>
        @csrf
        @include('landlords._form')

        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Optional first bank account</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Bank</label>
                    <select name="bank_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Account type</label>
                    <input name="account_type" value="{{ old('account_type') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Account name</label>
                    <input name="account_name" value="{{ old('account_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Account number</label>
                    <input name="account_number" value="{{ old('account_number') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium">Other details</label>
                    <textarea name="other_details" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('other_details') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Save</button>
            <a href="{{ route('landlords.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
</div>
@endsection
