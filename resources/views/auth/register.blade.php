@extends('layouts.auth')

@section('title', 'Create account')

@section('content')
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Create your customer account</h1>
        <p class="mt-2 text-sm text-muted">Sign up in under a minute and join your organisation on {{ config('app.name') }}.</p>
    </div>

    <div class="card p-6 sm:p-8">
        @if ($errors->any())
            <x-alert variant="error" class="mb-6">
                {{ $errors->first() }}
            </x-alert>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="space-y-5" novalidate>
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                        class="form-input @error('name') is-invalid @enderror" placeholder="e.g. Ethan Carter">
                    <x-field-error name="name" />
                </div>

                <div>
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                        class="form-input @error('email') is-invalid @enderror" placeholder="you@example.com">
                    <x-field-error name="email" />
                </div>

                <div>
                    <label for="phone" class="form-label">Phone <span class="font-normal text-muted">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel"
                        class="form-input @error('phone') is-invalid @enderror" placeholder="+1 (555) 000-0000">
                    <x-field-error name="phone" />
                </div>
            </div>

            <div>
                <label for="organisation_id" class="form-label">Your organisation</label>
                <select id="organisation_id" name="organisation_id" required class="form-select @error('organisation_id') is-invalid @enderror">
                    <option value="" disabled @selected(old('organisation_id') === null)>Select the organisation you are joining…</option>
                    @foreach ($organisations as $organisation)
                        <option value="{{ $organisation->id }}" @selected((string) old('organisation_id') === (string) $organisation->id)>
                            {{ $organisation->name }}@if ($organisation->industry) — {{ $organisation->industry }}@endif
                        </option>
                    @endforeach
                    <option value="new" @selected(old('organisation_id') === 'new')>+ My organisation is not listed — create it</option>
                </select>
                <x-field-error name="organisation_id" />

                <div id="new-organisation-field" class="mt-3 hidden">
                    <label for="new_organisation" class="form-label">New organisation name</label>
                    <input id="new_organisation" name="new_organisation" type="text" value="{{ old('new_organisation') }}"
                        class="form-input @error('new_organisation') is-invalid @enderror" placeholder="e.g. Brightwave Events">
                    <p class="form-hint">An organiser will be assigned to it by an administrator.</p>
                    <x-field-error name="new_organisation" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="form-label">Password</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" required autocomplete="new-password"
                            class="form-input !pr-11 @error('password') is-invalid @enderror" placeholder="At least 8 characters">
                        <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600" data-password-toggle="password" aria-label="Show password">
                            <x-icon name="eye" class="w-[1.125rem] h-[1.125rem]" data-eye />
                            <x-icon name="eye-off" class="w-[1.125rem] h-[1.125rem] hidden" data-eye-off />
                        </button>
                    </div>
                    <x-field-error name="password" />
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                        class="form-input" placeholder="Repeat your password">
                </div>
            </div>

            <p class="form-hint !mt-1">Use at least 8 characters, mixing letters and numbers.</p>

            <button type="submit" class="btn btn-primary btn-lg w-full">
                Create my account
                <x-icon name="arrow-right" class="w-4 h-4" />
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800">Sign in</a>
    </p>
    <p class="mt-2 text-center text-xs text-muted">
        Organisers and admins are created by an administrator — sign up here creates a customer account.
    </p>
@endsection
