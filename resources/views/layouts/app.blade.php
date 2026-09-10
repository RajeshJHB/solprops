<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SolProps')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 print:bg-white">
    <nav class="print:hidden border-b border-slate-200/80 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 justify-between">
                <div class="flex items-center gap-6">
                    <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="leading-tight">
                        <span class="block text-lg font-bold tracking-tight text-slate-900">SolProps</span>
                        <span class="block text-xs font-medium text-brand-hover">Property Manager</span>
                    </a>
                    @auth
                        <div class="relative" data-dropdown>
                            <button
                                type="button"
                                data-dropdown-trigger
                                aria-expanded="false"
                                aria-haspopup="true"
                                class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-900 transition-colors hover:bg-brand-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40 aria-expanded:bg-brand-soft"
                            >
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 text-white">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                    </svg>
                                </span>
                                <span>App Menu</span>
                            </button>

                            <div
                                data-dropdown-panel
                                class="invisible absolute left-0 top-full z-50 mt-2 w-52 origin-top-left scale-95 rounded-xl border border-slate-200/80 bg-white p-1.5 opacity-0 pointer-events-none transition duration-200"
                            >
                                <a
                                    href="{{ route('dashboard') }}"
                                    class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft"
                                >
                                    Dashboard
                                </a>
                                @if(Auth::user()->isPropertyManager())
                                    <div class="my-1.5 border-t border-slate-100"></div>
                                    <a href="{{ route('properties.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Buildings</a>
                                    @if(Auth::user()->isRoleManager() || Auth::user()->active_rental_portfolio_id)
                                        <div class="px-3 pt-2 pb-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Property Details</div>
                                        <a href="{{ route('property-details.index') }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Properties</a>
                                        <a href="{{ route('property-details.rental-ids') }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Lease ID</a>
                                        <a href="{{ route('managers.index') }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Managers</a>
                                    @endif
                                    <a href="{{ route('landlords.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Landlords</a>
                                    <a href="{{ route('tenants.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Tenants</a>
                                    <a href="{{ route('banks.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Banks</a>
                                @endif
                            </div>
                        </div>
                        @if(Auth::user()->isPropertyManager() || Auth::user()->isRoleManager())
                            <div class="relative" data-dropdown>
                                <button
                                    type="button"
                                    data-dropdown-trigger
                                    aria-expanded="false"
                                    aria-haspopup="true"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-900 transition-colors hover:bg-brand-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40 aria-expanded:bg-brand-soft"
                                >
                                    <span>Finance</span>
                                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>

                                <div
                                    data-dropdown-panel
                                    class="invisible absolute left-0 top-full z-50 mt-2 w-52 origin-top-left scale-95 rounded-xl border border-slate-200/80 bg-white p-1.5 opacity-0 pointer-events-none transition duration-200"
                                >
                                    <a
                                        href="{{ route('invoices.create') }}"
                                        class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft"
                                    >
                                        Invoice
                                    </a>
                                    <a
                                        href="{{ route('debit-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft"
                                    >
                                        Debit types
                                    </a>
                                    <a
                                        href="{{ route('credit-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft"
                                    >
                                        Credit types
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endauth
                </div>

                <div class="flex items-center gap-2">
                    @auth
                        <div class="relative" data-dropdown>
                            <button
                                type="button"
                                data-dropdown-trigger
                                aria-expanded="false"
                                aria-haspopup="true"
                                class="inline-flex items-center gap-2.5 rounded-full py-1 pl-1 pr-3 transition-colors hover:bg-brand-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40 aria-expanded:bg-brand-soft"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-semibold text-slate-900">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </span>
                                <span class="max-w-[10rem] truncate text-sm font-medium text-slate-700">{{ Auth::user()->name }}</span>
                            </button>

                            <div
                                data-dropdown-panel
                                class="invisible absolute right-0 top-full z-50 mt-2 w-56 origin-top-right scale-95 rounded-xl border border-slate-200/80 bg-white p-1.5 opacity-0 pointer-events-none transition duration-200"
                            >
                                @if(Auth::user()->isRoleManager())
                                    <div class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Admin</div>
                                    <a href="{{ route('roles.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                        Manage Roles
                                    </a>
                                    <a href="{{ route('user-roles.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                        Assign Roles
                                    </a>
                                @endif
                                @if(Auth::user()->canConfigureUtilityTypes())
                                    <a href="{{ route('rental-portfolios.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                        Rental portfolios
                                    </a>
                                    <a href="{{ route('utility-profiles.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                        Utility profiles
                                    </a>
                                @endif
                                @if(Auth::user()->isRoleManager())
                                    <a href="{{ route('licences.index') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                        Licences
                                    </a>
                                @endif
                                @if(Auth::user()->canConfigureUtilityTypes())
                                    <div class="my-1.5 border-t border-slate-100"></div>
                                @endif
                                <a href="{{ route('profile.show') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                    Profile
                                </a>
                                <a href="{{ route('profile.password') }}" class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">
                                    Password Reset
                                </a>
                                <div class="my-1.5 border-t border-slate-100"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center rounded-lg px-3 py-2.5 text-left text-sm font-medium text-red-600 transition-colors hover:bg-red-50">
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-brand-soft">Login</a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-brand px-3 py-2 text-sm font-medium text-slate-900 transition-colors hover:bg-brand-hover">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="py-10 print:py-0">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 print:max-w-none print:px-0">
            @if(session('error'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div id="validation-errors" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <ul>
                        @foreach ($errors->getMessages() as $field => $messages)
                            @foreach ($messages as $message)
                                <li data-error-field="{{ $field }}">{{ $message }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const dropdowns = document.querySelectorAll('[data-dropdown]');

            function closeDropdown(dropdown) {
                const trigger = dropdown.querySelector('[data-dropdown-trigger]');
                const panel = dropdown.querySelector('[data-dropdown-panel]');

                trigger?.setAttribute('aria-expanded', 'false');
                panel?.classList.add('invisible', 'opacity-0', 'scale-95', 'pointer-events-none');
                panel?.classList.remove('visible', 'opacity-100', 'scale-100', 'pointer-events-auto');
            }

            function openDropdown(dropdown) {
                dropdowns.forEach((other) => {
                    if (other !== dropdown) {
                        closeDropdown(other);
                    }
                });

                const trigger = dropdown.querySelector('[data-dropdown-trigger]');
                const panel = dropdown.querySelector('[data-dropdown-panel]');

                trigger?.setAttribute('aria-expanded', 'true');
                panel?.classList.remove('invisible', 'opacity-0', 'scale-95', 'pointer-events-none');
                panel?.classList.add('visible', 'opacity-100', 'scale-100', 'pointer-events-auto');
            }

            dropdowns.forEach((dropdown) => {
                const trigger = dropdown.querySelector('[data-dropdown-trigger]');
                const panel = dropdown.querySelector('[data-dropdown-panel]');

                trigger?.addEventListener('click', function (event) {
                    event.stopPropagation();
                    const isOpen = trigger.getAttribute('aria-expanded') === 'true';

                    if (isOpen) {
                        closeDropdown(dropdown);
                    } else {
                        openDropdown(dropdown);
                    }
                });
            });

            document.addEventListener('click', function (event) {
                dropdowns.forEach((dropdown) => {
                    if (!dropdown.contains(event.target)) {
                        closeDropdown(dropdown);
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    dropdowns.forEach(closeDropdown);
                }
            });
        });
    </script>
</body>
</html>
