@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $portfolios = $user->rentalPortfolios;
    $activePortfolio = $user->activeRentalPortfolio
        && $portfolios->contains('id', $user->active_rental_portfolio_id)
        ? $user->activeRentalPortfolio
        : null;
@endphp
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">SolProps</h1>
        <p class="text-sm font-medium text-brand-hover">Property Manager</p>
    </div>

    <div class="space-y-4">
        <div class="rounded-lg border border-cyan-100 bg-brand-soft p-4">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Active portfolio</h3>
            <p class="mt-1 text-sm text-slate-600">
                Select a portfolio to unlock its buildings and rental IDs.
                A Role Manager allocates portfolios and rental IDs to your account.
            </p>

            @if($portfolios->isNotEmpty())
                <form method="POST" action="{{ route('portfolio.active') }}" class="mt-3" id="active-portfolio-form">
                    @csrf
                    @method('PUT')
                    <label for="active_rental_portfolio_id" class="mb-1 block text-xs font-medium text-slate-600">Portfolio</label>
                    <select
                        name="active_rental_portfolio_id"
                        id="active_rental_portfolio_id"
                        class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                        onchange="this.form.submit()"
                    >
                        <option value="">— Select a portfolio —</option>
                        @foreach($portfolios as $portfolio)
                            <option
                                value="{{ $portfolio->id }}"
                                @selected($activePortfolio && (int) $activePortfolio->id === (int) $portfolio->id)
                            >
                                {{ $portfolio->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
                @error('active_rental_portfolio_id')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            @else
                <p class="mt-2 text-sm text-slate-600">
                    No rental portfolios have been allocated to you yet. Ask a Role Manager to assign one.
                </p>
            @endif
        </div>

        @if($activePortfolio)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Available in {{ $activePortfolio->name }}</h3>
                <p class="mt-1 text-sm text-slate-600">
                    These buildings and rental IDs are included in your selected portfolio.
                </p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <a
                        href="{{ route('property-details.index') }}"
                        class="rounded-lg border border-slate-200 px-4 py-3 transition-colors hover:border-brand hover:bg-brand-soft"
                    >
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Buildings</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $buildingCount }}</p>
                        <p class="mt-1 text-sm text-brand-hover">Browse buildings</p>
                    </a>
                    <a
                        href="{{ route('property-details.rental-ids') }}"
                        class="rounded-lg border border-slate-200 px-4 py-3 transition-colors hover:border-brand hover:bg-brand-soft"
                    >
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rental IDs</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900">{{ $rentalIdCount }}</p>
                        <p class="mt-1 text-sm text-brand-hover">Browse rental IDs</p>
                    </a>
                </div>
            </div>
        @elseif($portfolios->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Select a portfolio above to access buildings and rental IDs.
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="mt-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
</div>
@endsection
