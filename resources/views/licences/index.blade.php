@extends('layouts.app')

@section('title', 'Licences')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Property Manager licences</h1>
        <p class="mt-1 text-sm text-slate-600">
            Set how many active lease IDs each user may have. New property managers start with 1.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm text-slate-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Users</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Current licence</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $licensedUser)
                    <tr>
                        <td class="px-4 py-3 text-slate-900">
                            <div>{{ $licensedUser->name }}</div>
                            <div class="text-xs text-slate-500">{{ $licensedUser->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $licensedUser->licenceLabel() }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('licences.update', $licensedUser) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <label class="sr-only" for="max_active_lease_ids_{{ $licensedUser->id }}">Active lease IDs</label>
                                <input
                                    id="max_active_lease_ids_{{ $licensedUser->id }}"
                                    type="number"
                                    name="max_active_lease_ids"
                                    min="1"
                                    max="100000"
                                    value="{{ $licensedUser->isUnlimited() ? '' : $licensedUser->max_active_lease_ids }}"
                                    class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                                    @disabled($licensedUser->isUnlimited())
                                >
                                <label class="inline-flex items-center gap-1.5 text-sm text-slate-700">
                                    <input
                                        type="checkbox"
                                        name="unlimited"
                                        value="1"
                                        class="rounded border-slate-300 text-brand focus:ring-brand/30"
                                        @checked($licensedUser->isUnlimited())
                                        onchange="const input = this.form.querySelector('[name=max_active_lease_ids]'); input.disabled = this.checked; if (this.checked) { input.value = ''; }"
                                    >
                                    Unlimited
                                </label>
                                <button type="submit" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-slate-500">No property manager users yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
