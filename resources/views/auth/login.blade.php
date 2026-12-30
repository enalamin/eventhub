@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Welcome back</h1>
        <p class="mt-2 text-sm text-muted">Sign in to your {{ config('app.name') }} account to continue.</p>
    </div>

    <div class="card p-6 sm:p-8">
        @if ($errors->any())
            <x-alert variant="error" class="mb-6">
                {{ $errors->first() }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="form-label">Email address</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-icon name="mail" class="w-[1.125rem] h-[1.125rem]" />
                    </span>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        class="form-input !pl-10 @error('email') is-invalid @enderror" placeholder="you@example.com">
                </div>
                <x-field-error name="email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="form-label">Password</label>
                    <span class="text-xs text-muted">Forgot it? Ask your administrator.</span>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-icon name="lock" class="w-[1.125rem] h-[1.125rem]" />
                    </span>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        class="form-input !pl-10 !pr-11 @error('password') is-invalid @enderror" placeholder="Enter your password">
                    <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600" data-password-toggle="password" aria-label="Show password">
                        <x-icon name="eye" class="w-[1.125rem] h-[1.125rem]" data-eye />
                        <x-icon name="eye-off" class="w-[1.125rem] h-[1.125rem] hidden" data-eye-off />
                    </button>
                </div>
                <x-field-error name="password" />
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/40" @checked(old('remember'))>
                Keep me signed in on this device
            </label>

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Sign in
                <x-icon name="arrow-right" class="w-4 h-4" />
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-muted">
        New to {{ config('app.name') }}?
        <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800">Create a customer account</a>
    </p>
@endsection
