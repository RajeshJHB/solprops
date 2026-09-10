@extends('layouts.app')

@section('title', $landlord->displayName())

@section('content')
<div class="space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $landlord->displayName() }}</h1>
                <p class="text-sm text-slate-600">{{ $landlord->unique_code }} @if($landlord->company_name)· {{ $landlord->company_name }}@endif</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('landlords.edit', $landlord) }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold hover:bg-brand-hover">Edit</a>
                <a href="{{ route('landlords.index') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back</a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        <dl class="grid gap-3 text-sm md:grid-cols-2">
            <div><dt class="text-slate-500">Telephone</dt><dd>{{ $landlord->telephone ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Email</dt><dd>{{ $landlord->email ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Registration</dt><dd>{{ $landlord->company_registration_number ?: '—' }}</dd></div>
            <div><dt class="text-slate-500">Charge Tax</dt><dd>{{ $landlord->charge_tax ? 'Yes' : 'No' }}</dd></div>
            @if($landlord->charge_tax)
                <div><dt class="text-slate-500">Tax Number</dt><dd>{{ $landlord->vat_number ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Type of Tax</dt><dd>{{ $landlord->tax_type ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Tax percentage</dt><dd>{{ $landlord->tax_percentage !== null ? $landlord->tax_percentage.'%' : '—' }}</dd></div>
                <div><dt class="text-slate-500">Amounts</dt><dd>{{ $landlord->tax_inclusion?->label() ?: '—' }}</dd></div>
            @endif
            <div class="md:col-span-2"><dt class="text-slate-500">Postal</dt><dd>{{ $landlord->postal_address ?: '—' }}</dd></div>
            <div class="md:col-span-2"><dt class="text-slate-500">Physical</dt><dd>{{ $landlord->physical_address ?: '—' }}</dd></div>
        </dl>
    </div>

    @php
        $editingAccount = $editingAccount ?? null;
    @endphp
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">Bank accounts</h2>
        <ul class="mb-6 space-y-2 text-sm">
            @forelse($landlord->bankAccounts as $account)
                <li @class([
                    'flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2',
                    'border-brand bg-brand-soft' => $editingAccount?->is($account),
                    'border-slate-100' => ! $editingAccount?->is($account),
                ])>
                    <span>{{ $account->label() }} @if($account->account_type)<span class="text-slate-500">· {{ $account->account_type }}</span>@endif</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('landlords.bank-accounts.edit', [$landlord, $account]) }}#bank-account-form" class="text-brand-hover hover:underline">Edit</a>
                        <form method="POST" action="{{ route('landlords.bank-accounts.destroy', [$landlord, $account]) }}" onsubmit="return confirm('Remove this account?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-600 hover:underline">Remove</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="text-slate-500">No accounts yet.</li>
            @endforelse
        </ul>

        <form
            id="bank-account-form"
            method="POST"
            action="{{ $editingAccount ? route('landlords.bank-accounts.update', [$landlord, $editingAccount]) : route('landlords.bank-accounts.store', $landlord) }}"
            class="grid gap-3 rounded-lg bg-slate-50 p-4 md:grid-cols-2"
        >
            @csrf
            @if($editingAccount)
                @method('PUT')
            @endif
            <h3 class="text-sm font-semibold text-slate-700 md:col-span-2">{{ $editingAccount ? 'Edit account' : 'Add account' }}</h3>
            <div>
                <label class="mb-1 block text-sm font-medium">Bank</label>
                <select name="bank_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}" @selected((string) old('bank_id', $editingAccount?->bank_id) === (string) $bank->id)>{{ $bank->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account type</label>
                <input name="account_type" value="{{ old('account_type', $editingAccount?->account_type) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account name *</label>
                <input name="account_name" value="{{ old('account_name', $editingAccount?->account_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account number *</label>
                <input name="account_number" value="{{ old('account_number', $editingAccount?->account_number) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium">Other details</label>
                <textarea name="other_details" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('other_details', $editingAccount?->other_details) }}</textarea>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">{{ $editingAccount ? 'Save changes' : 'Add account' }}</button>
                @if($editingAccount)
                    <a href="{{ route('landlords.show', $landlord) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
