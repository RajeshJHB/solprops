@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">SolProps</h1>
        <p class="text-sm font-medium text-brand-hover">Property Manager</p>
    </div>

    <div class="rounded-lg border border-cyan-100 bg-brand-soft p-4">
        <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Active portfolio</h3>

        @if($user->rentalPortfolios->isNotEmpty())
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
                    @foreach($user->rentalPortfolios as $portfolio)
                        <option
                            value="{{ $portfolio->id }}"
                            @selected((int) $user->active_rental_portfolio_id === (int) $portfolio->id)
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
            <p class="mt-2 text-sm text-slate-600">No rental portfolios have been allocated to you yet.</p>
        @endif
    </div>

    @if(session('success'))
        <div class="mt-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif
</div>
@endsection
