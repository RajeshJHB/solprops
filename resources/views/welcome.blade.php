<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>SolProps</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50">
        <div class="flex min-h-screen flex-col">
            @if (Route::has('login'))
                <nav class="flex items-center justify-between p-6">
                    <div class="leading-tight">
                        <span class="block text-lg font-bold tracking-tight text-slate-900">SolProps</span>
                        <span class="block text-xs font-medium text-brand-hover">Property Manager</span>
                    </div>
                    <div class="flex gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="rounded-lg bg-brand px-6 py-2 font-semibold text-slate-900 transition-colors hover:bg-brand-hover">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-6 py-2 font-semibold text-slate-900 transition-colors hover:bg-brand-soft">
                                Log in
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg bg-brand px-6 py-2 font-semibold text-slate-900 transition-colors hover:bg-brand-hover">
                                    Register
                                </a>
                            @endif
                        @endauth
                    </div>
                </nav>
            @endif
            <div class="flex flex-1 flex-col items-center justify-center px-6 text-center">
                <h1 class="text-5xl font-bold tracking-tight text-slate-900">SolProps</h1>
                <p class="mt-2 text-lg font-medium text-brand-hover">Property Manager</p>
                <p class="mt-4 max-w-md text-slate-600">Portfolio rental management for property managers, landlords, and tenants.</p>
            </div>
        </div>
    </body>
</html>
