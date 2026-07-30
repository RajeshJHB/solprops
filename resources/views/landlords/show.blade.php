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
            <div><dt class="text-slate-500">VAT</dt><dd>{{ $landlord->vat_number ?: '—' }}</dd></div>
            <div class="md:col-span-2"><dt class="text-slate-500">Postal</dt><dd>{{ $landlord->postal_address ?: '—' }}</dd></div>
            <div class="md:col-span-2"><dt class="text-slate-500">Physical</dt><dd>{{ $landlord->physical_address ?: '—' }}</dd></div>
        </dl>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold">Bank accounts</h2>
        <ul class="mb-6 space-y-2 text-sm">
            @forelse($landlord->bankAccounts as $account)
                <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2">
                    <span>{{ $account->label() }} @if($account->account_type)<span class="text-slate-500">· {{ $account->account_type }}</span>@endif</span>
                    <form method="POST" action="{{ route('landlords.bank-accounts.destroy', [$landlord, $account]) }}" onsubmit="return confirm('Remove this account?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 hover:underline">Remove</button>
                    </form>
                </li>
            @empty
                <li class="text-slate-500">No accounts yet.</li>
            @endforelse
        </ul>

        <form method="POST" action="{{ route('landlords.bank-accounts.store', $landlord) }}" class="grid gap-3 rounded-lg bg-slate-50 p-4 md:grid-cols-2">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium">Bank</label>
                <select name="bank_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account type</label>
                <input name="account_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account name *</label>
                <input name="account_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Account number *</label>
                <input name="account_number" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium">Other details</label>
                <textarea name="other_details" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Add account</button>
            </div>
        </form>
    </div>
</div>
@endsection
