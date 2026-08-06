@extends('layouts.app')

@section('title', 'Licences')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Property Manager licences</h1>
        <p class="mt-1 text-sm text-slate-600">Manual licence assignment. Self-registered managers start on the 1 active rental ID tier.</p>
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
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Portfolio</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Assigned users</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Current licence</th>
                    <th class="px-4 py-3 text-left font-semibold text-slate-700">Update</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($propertyManagers as $propertyManager)
                    <tr>
                        <td class="px-4 py-3 text-slate-900">{{ $propertyManager->nickname }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            @forelse($propertyManager->activeUsers as $assignedUser)
                                <div>{{ $assignedUser->name }} <span class="text-slate-400">({{ $assignedUser->email }})</span></div>
                            @empty
                                <span class="italic text-slate-400">Orphaned</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $propertyManager->licenceLabel() }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('licences.update', $propertyManager) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <select name="licence_tier" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                                    @foreach($licenceTiers as $tier)
                                        <option value="{{ $tier['value'] }}" @selected($propertyManager->licence_tier?->value === $tier['value'])>
                                            {{ $tier['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded-lg bg-brand px-3 py-2 text-sm font-semibold text-slate-900 hover:bg-brand-hover">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">No property managers yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
