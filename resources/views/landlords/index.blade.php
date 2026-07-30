@extends('layouts.app')

@section('title', 'Landlords')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Landlords</h1>
            <p class="text-sm text-slate-600">People and companies who own units in your portfolio.</p>
        </div>
        <a href="{{ route('landlords.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">Add landlord</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Code</th>
                    <th class="px-3 py-2 text-left font-semibold">Name</th>
                    <th class="px-3 py-2 text-left font-semibold">Company</th>
                    <th class="px-3 py-2 text-left font-semibold">Accounts</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($landlords as $landlord)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $landlord->unique_code }}</td>
                        <td class="px-3 py-3">{{ $landlord->displayName() }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ $landlord->company_name ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $landlord->bank_accounts_count }}</td>
                        <td class="px-3 py-3 text-right">
                            <a href="{{ route('landlords.show', $landlord) }}" class="font-medium text-brand-hover hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">No landlords yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
