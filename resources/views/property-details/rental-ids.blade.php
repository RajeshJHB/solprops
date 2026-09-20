@extends('layouts.app')

@section('title', 'Lease ID')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Lease ID</h1>
            <p class="mt-1 text-sm text-slate-600">
                Complete rental records for the current portfolio, including deactivated IDs kept for billing.
            </p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <form method="GET" action="{{ route('property-details.rental-ids') }}" class="flex items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Show</label>
                    <select
                        id="status"
                        name="status"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                    >
                        <option value="active" @selected($status === 'active')>Active</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                        <option value="deleted_prop" @selected($status === 'deleted_prop')>Deleted</option>
                        <option value="all" @selected($status === 'all')>All Lease IDs</option>
                    </select>
                </div>
            </form>
            <a href="{{ route('property-details.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Back to buildings</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Lease ID</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Property</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Property Name</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Landlord</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Landlord bank</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Tenant</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Lease start</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Lease end</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">M2M</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">M2M start</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Deactivation</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">End reason</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Status</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold">Documents</th>
                    <th class="whitespace-nowrap px-3 py-2 text-left font-semibold"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($leases as $lease)
                    @php
                            $isCurrentOnUnit = $lease->isCurrentOnUnit();
                            $leaseUrl = $isCurrentOnUnit && $lease->unit
                                ? route('units.edit', ['unit' => $lease->unit, 'from' => 'rental-ids'])
                                : route('property-details.rental-ids.edit', $lease);
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap px-3 py-3 font-mono font-medium">
                            <a href="{{ $leaseUrl }}" class="text-brand-hover hover:underline">{{ $lease->rentalIdLabel() }}</a>
                        </td>
                        <td class="px-3 py-3">
                            <div class="font-medium text-slate-900">{{ $lease->propertyNickName() }}</div>
                            <div class="text-xs text-slate-500">{{ $lease->propertyBuildingName() ?: '—' }}</div>
                        </td>
                        <td class="px-3 py-3">
                            <div class="font-medium text-slate-900">{{ $lease->unitDisplayName() }}</div>
                            <div class="text-xs text-slate-500">{{ $lease->unitAddress() ?: 'No billing ref' }}</div>
                        </td>
                        <td class="px-3 py-3">{{ $lease->landlord?->displayName() ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $lease->landlordBankAccount?->label() ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $lease->occupantLabel() }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ optional($lease->lease_start_date)->format('Y-m-d') ?: '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ optional($lease->lease_end_date)->format('Y-m-d') ?: '—' }}</td>
                        <td class="px-3 py-3">{{ $lease->month_to_month ? 'Y' : 'N' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ optional($lease->month_to_month_start_date)->format('Y-m-d') ?: '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ optional($lease->lease_deactivated_on)->format('Y-m-d') ?: '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ $lease->lease_end_reason?->label() ?: '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ $lease->leaseStatusLabel() }}</td>
                        <td class="px-3 py-3">
                            @if($isCurrentOnUnit && $lease->unit->leaseDocuments->isNotEmpty())
                                {{ $lease->unit->leaseDocuments->count() }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 text-right space-x-3">
                            @if($isCurrentOnUnit)
                                <a href="{{ $leaseUrl }}" class="font-medium text-slate-700 hover:underline">Lease</a>
                            @elseif($lease->property_deleted)
                                <a href="{{ route('property-details.rental-ids.edit', $lease) }}" class="font-medium text-slate-700 hover:underline">Edit</a>
                            @endif
                            @include('units.partials.import-invoices-button', [
                                'importLease' => $lease,
                                'importFrom' => \App\Support\LeaseScreenReturn::RENTAL_IDS,
                                'importClass' => 'font-medium text-slate-700 hover:underline',
                            ])
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="15" class="px-3 py-8 text-center text-slate-500">
                            @if($status === 'active')
                                No active rental records.
                            @elseif($status === 'inactive')
                                No inactive rental records.
                            @elseif($status === 'deleted_prop')
                                No Deleted rental records.
                            @else
                                No rental records yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
