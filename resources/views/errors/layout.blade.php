<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col items-center justify-center bg-canvas px-6 py-16 text-center font-sans antialiased">
    <a href="{{ route('home') }}" class="mb-10"><x-logo size="md" /></a>

    <div class="w-full max-w-md">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-icon name="@yield('icon', 'alert-circle')" class="w-8 h-8" />
        </div>
        <p class="mt-6 text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Error @yield('code')</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">@yield('title')</h1>
        <p class="mt-3 text-sm leading-relaxed text-muted">@yield('message')</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn btn-primary"><x-icon name="arrow-left" /> Back to home</a>
            @auth
                <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn btn-secondary">Go to my dashboard</a>
            @endauth
        </div>
    </div>
</body>
</html>
