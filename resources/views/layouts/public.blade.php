<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Events') · {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', 'Browse published events and book your place.')">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
    <header class="sticky top-0 z-40 border-b border-line/80 bg-white/80 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="rounded-lg">
                <x-logo size="md" />
            </a>

            <nav class="flex items-center gap-1.5 sm:gap-3">
                <a href="{{ route('events.index') }}" class="btn btn-ghost {{ request()->routeIs('events.*') ? '!text-brand-700' : '' }}">
                    <x-icon name="calendar" class="w-4 h-4" /> Events
                </a>

                @auth
                    <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-secondary">
                        <x-icon name="dashboard" class="w-4 h-4" /> Dashboard
                    </a>
                    @if (auth()->user()->isCustomer())
                        <a href="{{ route('customer.bookings.index') }}" class="btn btn-primary">
                            <x-icon name="ticket" class="w-4 h-4" /> My bookings
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-4 px-4 py-8 sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <x-logo size="sm" />
            <p class="text-sm text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}. Built for event teams.</p>
        </div>
    </footer>

    @include('partials.toasts')

    @stack('scripts')
</body>
</html>
