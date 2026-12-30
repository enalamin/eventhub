@extends('layouts.app')

@section('title', 'Profile & security')

@php
    $user = auth()->user();
    $sidebarCount = match (true) {
        $user->isAdministrator() => \App\Models\User::query()->manageableBy($user)->count(),
        $user->isOrganiser() => \App\Models\User::query()->customers()->where('organisation_id', $user->organisation_id ?? 0)->count(),
        default => null,
    };
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">Account</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Profile &amp; security
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Account"
        title="Profile & security"
        subtitle="Update your personal details and keep your password strong."
    />

    <div class="mt-7 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Profile details --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Personal details</h2>
                        <p class="mt-0.5 text-xs text-muted">This information is shown to your team</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" class="space-y-5" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="name" class="form-label">Full name</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name"
                                    class="form-input @error('name') is-invalid @enderror">
                                <x-field-error name="name" />
                            </div>
                            <div>
                                <label for="email" class="form-label">Email address</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                                    class="form-input @error('email') is-invalid @enderror">
                                <x-field-error name="email" />
                            </div>
                            <div>
                                <label for="phone" class="form-label">Phone <span class="font-normal text-muted">(optional)</span></label>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel"
                                    class="form-input @error('phone') is-invalid @enderror">
                                <x-field-error name="phone" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-line pt-5">
                            <button type="submit" class="btn btn-primary"><x-icon name="check-circle" /> Save changes</button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- Password --}}
            <section class="card" id="password">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Change password</h2>
                        <p class="mt-0.5 text-xs text-muted">Choose a new password — at least 8 characters</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}" class="space-y-5" novalidate>
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="form-label">Current password</label>
                            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                                class="form-input @error('current_password') is-invalid @enderror">
                            <x-field-error name="current_password" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="new_password" class="form-label">New password</label>
                                <div class="relative">
                                    <input id="new_password" name="password" type="password" required autocomplete="new-password"
                                        class="form-input !pr-11 @error('password') is-invalid @enderror" placeholder="At least 8 characters">
                                    <button type="button" class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-600" data-password-toggle="new_password" aria-label="Show password">
                                        <x-icon name="eye" class="w-[1.125rem] h-[1.125rem]" data-eye />
                                        <x-icon name="eye-off" class="w-[1.125rem] h-[1.125rem] hidden" data-eye-off />
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="password_confirmation" class="form-label">Confirm new password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                    class="form-input @error('password_confirmation') is-invalid @enderror">
                            </div>
                        </div>
                        <x-field-error name="password" />
                        <x-field-error name="current_password" />

                        <div class="flex items-center justify-end gap-2 border-t border-line pt-5">
                            <button type="submit" class="btn btn-primary"><x-icon name="key" /> Update password</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        {{-- Sidebar: account summary --}}
        <aside class="space-y-6">
            <section class="card">
                <div class="card-body flex flex-col items-center text-center">
                    <x-avatar :user="$user" size="xl" class="!w-20 !h-20 !text-2xl" />
                    <h3 class="mt-3 text-base font-bold text-slate-900">{{ $user->name }}</h3>
                    <p class="text-sm text-muted break-all">{{ $user->email }}</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        <x-role-badge :role="$user->role" />
                        <x-status-badge :status="$user->status" />
                    </div>
                </div>
                <div class="border-t border-line px-5 py-4">
                    <dl class="space-y-3 text-sm">
                        @if ($user->organisation)
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">Organisation</dt>
                                <dd class="truncate font-semibold text-slate-800">{{ $user->organisation->name }}</dd>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-muted">Scope</dt>
                                <dd class="font-semibold text-slate-800">Platform-wide</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Member since</dt>
                            <dd class="font-semibold text-slate-800">{{ $user->created_at?->format('M Y') }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            @if ($user->isCustomer() && $user->organisation)
                <section class="rounded-2xl border border-brand-100 bg-brand-50/70 p-5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm"><x-icon name="building" class="w-4 h-4" /></span>
                        <h3 class="text-sm font-semibold text-brand-900">Your organisation</h3>
                    </div>
                    <p class="mt-3 text-xs leading-relaxed text-brand-900/80">
                        You signed up with <strong class="font-semibold">{{ $user->organisation->name }}</strong>. The organisers of this organisation can see your profile. Contact them if you need to move organisations.
                    </p>
                </section>
            @endif
        </aside>
    </div>
@endsection
