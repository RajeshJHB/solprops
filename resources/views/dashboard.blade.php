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
<div class="space-y-6">
    @if(session('success'))
        <div class="rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-brand-hover">Property Manager</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">{{ $user->name }}</h1>
            </div>

            <div class="w-full sm:w-80">
                @if($portfolios->isNotEmpty())
                    <form method="POST" action="{{ route('portfolio.active') }}" id="active-portfolio-form">
                        @csrf
                        @method('PUT')
                        <label for="active_rental_portfolio_id" class="mb-1 block text-xs font-medium text-slate-600">Portfolio</label>
                        <select
                            name="active_rental_portfolio_id"
                            id="active_rental_portfolio_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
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
                    <p class="text-sm text-slate-600">
                        No rental portfolios have been allocated to you yet. Ask a Role Manager to assign one.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Building Name</th>
                        <th class="px-3 py-2 text-left font-semibold">Building Nickname</th>
                        <th class="px-3 py-2 text-left font-semibold">Property Name</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($units as $unit)
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-900">
                                @if($unit->property)
                                    <a href="{{ route('properties.show', $unit->property) }}" class="text-brand-hover hover:underline">{{ $unit->buildingName() }}</a>
                                @else
                                    {{ $unit->buildingName() }}
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-700">
                                @if($unit->property)
                                    <a href="{{ route('properties.show', $unit->property) }}" class="text-brand-hover hover:underline">{{ $unit->buildingNickName() }}</a>
                                @else
                                    {{ $unit->buildingNickName() }}
                                @endif
                            </td>
                            <td class="px-3 py-3 font-medium">
                                @if($unit->property)
                                    <a href="{{ route('properties.units.show', [$unit->property, $unit]) }}" class="text-brand-hover hover:underline">{{ $unit->displayName() }}</a>
                                @else
                                    {{ $unit->displayName() }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-3 py-8 text-center text-slate-500">
                                @if($activePortfolio)
                                    No properties in this portfolio yet.
                                @elseif($portfolios->isNotEmpty())
                                    Select a portfolio to see its buildings and properties.
                                @else
                                    No properties to show yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
