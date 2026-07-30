@extends('layouts.app')

@section('title', 'Tenants')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-slate-900">Tenants</h1>
        <a href="{{ route('tenants.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover">Add tenant</a>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold">Name</th>
                    <th class="px-3 py-2 text-left font-semibold">Reference</th>
                    <th class="px-3 py-2 text-left font-semibold">Credit check</th>
                    <th class="px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($tenants as $tenant)
                    <tr>
                        <td class="px-3 py-3 font-medium">{{ $tenant->displayName() }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($tenant->reference, 40) ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $tenant->credit_check_path ? 'Uploaded' : '—' }}</td>
                        <td class="px-3 py-3 text-right"><a href="{{ route('tenants.show', $tenant) }}" class="font-medium text-brand-hover hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">No tenants yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
