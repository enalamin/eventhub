<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · {{ config('app.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
    <div class="flex min-h-full">
        {{-- Left: brand panel --}}
        <aside class="relative hidden w-[44%] flex-col justify-between overflow-hidden bg-brand-950 p-10 text-white lg:flex xl:p-14">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -left-24 -top-24 h-96 w-96 rounded-full bg-brand-600/40 blur-3xl"></div>
                <div class="absolute -bottom-32 -right-16 h-[28rem] w-[28rem] rounded-full bg-accent-600/30 blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 26px 26px;"></div>
            </div>

            <div class="relative">
                <a href="{{ route('home') }}" class="inline-flex rounded-lg">
                    <x-logo size="lg" :dark="true" />
                </a>
            </div>

            <div class="relative max-w-md">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">Event operations, simplified</p>
                <h2 class="mt-4 text-3xl font-bold leading-tight tracking-tight xl:text-4xl">
                    One workspace for admins, organisers, and the people who show up.
                </h2>
                <p class="mt-4 text-[0.9375rem] leading-relaxed text-brand-200/90">
                    Manage your team, keep every organisation's customer list in the right hands, and let customers sign up on their own.
                </p>

                <ul class="mt-8 space-y-3.5 text-sm text-brand-100">
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-white/10 text-brand-200"><x-icon name="shield-check" class="w-3.5 h-3.5" /></span>
                        Role-based access for admins and organisers
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-white/10 text-brand-200"><x-icon name="building" class="w-3.5 h-3.5" /></span>
                        Customer lists scoped to each organisation
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-white/10 text-brand-200"><x-icon name="user-plus" class="w-3.5 h-3.5" /></span>
                        Self-service sign up for customers
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-brand-300/80">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </aside>

        {{-- Right: form --}}
        <main class="flex flex-1 flex-col bg-canvas">
            <div class="flex items-center justify-between px-6 py-5 lg:px-10">
                <a href="{{ route('home') }}" class="lg:hidden">
                    <x-logo size="md" />
                </a>
                <div class="ml-auto flex items-center gap-4">
                    <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-slate-900">
                        <x-icon name="calendar" class="w-4 h-4" /> Browse events
                    </a>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-slate-900">
                        <x-icon name="arrow-left" class="w-4 h-4" /> Back to home
                    </a>
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center px-6 pb-12 pt-4 lg:px-10">
                <div class="w-full max-w-md">
                    @yield('content')
                </div>
            </div>
        </main>
    </div>

    @include('partials.toasts')
</body>
</html>
