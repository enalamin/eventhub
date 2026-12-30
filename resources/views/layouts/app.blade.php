<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
    @php
        $user = auth()->user();
        $organisation = $user?->organisation;

        $navTitle = match ($user->role) {
            \App\Enums\UserRole::SuperAdmin => 'Platform administration',
            \App\Enums\UserRole::Admin => $organisation?->name ?? 'Organisation administration',
            \App\Enums\UserRole::Organiser => $organisation?->name ?? 'Organiser workspace',
            \App\Enums\UserRole::Customer => $organisation?->name ?? 'My account',
        };
    @endphp

    {{-- Mobile overlay --}}
    <div id="sidebar-overlay" class="pointer-events-none fixed inset-0 z-40 bg-slate-900/50 opacity-0 backdrop-blur-[2px] transition-opacity duration-200 lg:hidden"></div>

    <div class="flex min-h-full">
        {{-- Sidebar --}}
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" aria-label="Main navigation">
            <div class="flex h-16 items-center justify-between gap-2 px-5">
                <a href="{{ route($user->role->homeRoute()) }}" class="rounded-lg">
                    <x-logo size="md" />
                </a>
                <button type="button" class="btn-ghost btn btn-sm px-2 lg:hidden" data-sidebar-close aria-label="Close menu">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-0.5 overflow-y-auto px-4 py-4">
                @if ($user->isAdministrator())
                    <p class="px-3 pb-2 text-[0.6875rem] font-semibold uppercase tracking-widest text-slate-400">Overview</p>
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                        <x-icon name="dashboard" /> Dashboard
                    </a>

                    <p class="px-3 pb-2 pt-5 text-[0.6875rem] font-semibold uppercase tracking-widest text-slate-400">Manage</p>
                    <a href="{{ route('admin.staff.index') }}" class="nav-link {{ request()->routeIs('admin.staff.*') ? 'is-active' : '' }}">
                        <x-icon name="users" /> Staff accounts
                        @isset($sidebarCount)
                            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums text-slate-500">{{ $sidebarCount }}</span>
                        @endisset
                    </a>
                    <a href="{{ route('admin.events.index') }}" class="nav-link {{ request()->routeIs('admin.events.*') ? 'is-active' : '' }}">
                        <x-icon name="calendar" /> Events
                        @isset($sidebarEventCount)
                            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums text-slate-500">{{ $sidebarEventCount }}</span>
                        @endisset
                    </a>
                @elseif ($user->isOrganiser())
                    <p class="px-3 pb-2 text-[0.6875rem] font-semibold uppercase tracking-widest text-slate-400">Workspace</p>
                    <a href="{{ route('organiser.dashboard') }}" class="nav-link {{ request()->routeIs('organiser.dashboard') ? 'is-active' : '' }}">
                        <x-icon name="dashboard" /> Dashboard
                    </a>
                    <a href="{{ route('organiser.customers.index') }}" class="nav-link {{ request()->routeIs('organiser.customers.*') ? 'is-active' : '' }}">
                        <x-icon name="users" /> Customers
                        @isset($sidebarCount)
                            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums text-slate-500">{{ $sidebarCount }}</span>
                        @endisset
                    </a>
                    <a href="{{ route('organiser.events.index') }}" class="nav-link {{ request()->routeIs('organiser.events.*') ? 'is-active' : '' }}">
                        <x-icon name="calendar" /> Events
                        @isset($sidebarEventCount)
                            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums text-slate-500">{{ $sidebarEventCount }}</span>
                        @endisset
                    </a>
                @else
                    <p class="px-3 pb-2 text-[0.6875rem] font-semibold uppercase tracking-widest text-slate-400">My account</p>
                    <a href="{{ route('customer.dashboard') }}" class="nav-link {{ request()->routeIs('customer.dashboard') ? 'is-active' : '' }}">
                        <x-icon name="dashboard" /> Dashboard
                    </a>
                    <a href="{{ route('events.index') }}" class="nav-link {{ request()->routeIs('events.*') ? 'is-active' : '' }}">
                        <x-icon name="calendar" /> Browse events
                    </a>
                    <a href="{{ route('customer.bookings.index') }}" class="nav-link {{ request()->routeIs('customer.bookings.*') ? 'is-active' : '' }}">
                        <x-icon name="ticket" /> My bookings
                        @isset($sidebarBookingCount)
                            <span class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums text-slate-500">{{ $sidebarBookingCount }}</span>
                        @endisset
                    </a>
                @endif

                <p class="px-3 pb-2 pt-5 text-[0.6875rem] font-semibold uppercase tracking-widest text-slate-400">Account</p>
                <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">
                    <x-icon name="settings" /> Profile &amp; security
                </a>
            </nav>

            {{-- Context card --}}
            <div class="px-4 pb-4">
                <div class="rounded-2xl border border-line bg-canvas p-4">
                    @if ($user->isAdministrator())
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                                <x-icon name="shield-check" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-[0.8125rem] font-semibold text-slate-800">{{ $navTitle }}</p>
                                <p class="text-xs text-muted">{{ $user->isSuperAdmin() ? 'Full platform access' : 'Organisation scope' }}</p>
                            </div>
                        </div>
                    @elseif ($user->isOrganiser() && $organisation)
                        <div class="flex items-center gap-2.5">
                            <x-org-avatar :organisation="$organisation" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate text-[0.8125rem] font-semibold text-slate-800">{{ $organisation->name }}</p>
                                <p class="text-xs text-muted">Organiser workspace</p>
                            </div>
                        </div>
                    @elseif ($user->isCustomer() && $organisation)
                        <div class="flex items-center gap-2.5">
                            <x-org-avatar :organisation="$organisation" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate text-[0.8125rem] font-semibold text-slate-800">{{ $organisation->name }}</p>
                                <p class="text-xs text-muted">Customer account</p>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-muted">Your account is active.</p>
                    @endif
                </div>
            </div>
        </aside>

        {{-- Main column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                <button type="button" class="btn btn-ghost -ml-1.5 px-2 lg:hidden" data-sidebar-open aria-expanded="false" aria-controls="app-sidebar" aria-label="Open menu">
                    <x-icon name="menu" class="w-5 h-5" />
                </button>

                <div class="min-w-0 flex-1">
                    @hasSection('topbar')
                        @yield('topbar')
                    @else
                        <p class="truncate text-sm font-medium text-muted">@yield('title', 'Dashboard')</p>
                    @endif
                </div>

                {{-- Account menu --}}
                <div class="relative" data-dropdown>
                    <button type="button" class="flex items-center gap-2 rounded-full border border-transparent py-1 pl-1 pr-2 transition hover:border-line hover:bg-slate-50" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                        <x-avatar :user="$user" size="sm" />
                        <span class="hidden text-left sm:block">
                            <span class="block max-w-[10rem] truncate text-[0.8125rem] font-semibold leading-tight text-slate-800">{{ $user->name }}</span>
                            <span class="block text-[0.6875rem] leading-tight text-muted">{{ $user->role->label() }}</span>
                        </span>
                        <x-icon name="chevron-down" class="w-4 h-4 text-slate-400" />
                    </button>

                    <div class="absolute right-0 z-50 mt-2 hidden w-60 origin-top-right rounded-xl border border-line bg-white p-1.5 shadow-pop" data-dropdown-menu role="menu">
                        <div class="flex items-center gap-3 rounded-lg px-2.5 py-2">
                            <x-avatar :user="$user" size="md" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="my-1 h-px bg-line"></div>
                        <a href="{{ route('profile.edit') }}" class="nav-link !py-2 !text-[0.8125rem]" role="menuitem">
                            <x-icon name="settings" class="!w-4 !h-4" /> Profile &amp; security
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link !w-full !py-2 !text-[0.8125rem] text-left" role="menuitem">
                                <x-icon name="logout" class="!w-4 !h-4" /> Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto w-full max-w-7xl">
                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-line px-4 py-5 text-xs text-muted sm:px-6 lg:px-8">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2">
                    <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
                    <p>Signed in as <span class="font-medium text-slate-600">{{ $user->role->label() }}</span></p>
                </div>
            </footer>
        </div>
    </div>

    @include('partials.toasts')

    @stack('scripts')
</body>
</html>
