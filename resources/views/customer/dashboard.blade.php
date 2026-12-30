@extends('layouts.app')

@section('title', 'My dashboard')

@php
    $user = auth()->user();
    $organisation = $user->organisation;
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">My account</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Dashboard
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Customer dashboard"
        :title="'Hello, '.$user->first_name"
        :subtitle="'This is your personal space on '.config('app.name').'. Your details are below — keep them up to date.'"
    >
        <x-slot:actions>
            <a href="{{ route('profile.edit') }}" class="btn btn-primary"><x-icon name="settings" /> Edit profile</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-7 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Personal details --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Your details</h2>
                        <p class="mt-0.5 text-xs text-muted">Used by your event organiser to reach you</p>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-ghost btn-sm"><x-icon name="edit" class="w-4 h-4" /> Edit</a>
                </div>
                <div class="card-body">
                    <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="user" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Full name</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $user->name }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="mail" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Email address</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $user->email }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="phone" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Phone</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $user->phone ?: 'Not provided' }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="calendar" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Member since</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $user->created_at?->format('F j, Y') }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Security --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Account security</h2>
                        <p class="mt-0.5 text-xs text-muted">Keep your account safe</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-canvas p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-brand-600 shadow-card"><x-icon name="key" class="w-5 h-5" /></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-900">Password</p>
                                <p class="text-xs text-muted">Use a strong password you do not reuse elsewhere</p>
                            </div>
                        </div>
                        <a href="{{ route('profile.edit') }}#password" class="btn btn-secondary btn-sm">Change password</a>
                    </div>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Organisation card --}}
            <section class="card overflow-hidden">
                <div class="relative h-20 bg-gradient-to-r from-brand-600 via-brand-500 to-accent-500">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
                </div>
                <div class="px-5 pb-5">
                    <div class="-mt-7 flex items-end justify-between">
                        <x-org-avatar :organisation="$organisation" size="lg" class="!rounded-2xl ring-4 ring-white" />
                        @if ($organisation)
                            <span class="badge badge-brand mb-1"><x-icon name="building" class="w-3 h-3" /> Your organisation</span>
                        @endif
                    </div>
                    <h3 class="mt-3 text-base font-bold text-slate-900">{{ $organisation?->name ?? 'No organisation' }}</h3>
                    @if ($organisation?->industry)
                        <p class="mt-0.5 text-sm text-muted">{{ $organisation->industry }}</p>
                    @endif
                    @if ($organisation?->website)
                        <a href="{{ $organisation->website }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
                            <x-icon name="globe" class="w-4 h-4" /> {{ parse_url($organisation->website, PHP_URL_HOST) }}
                        </a>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl border border-brand-100 bg-brand-50/70 p-5">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-brand-600 shadow-sm"><x-icon name="info" class="w-4 h-4" /></span>
                    <h3 class="text-sm font-semibold text-brand-900">Who can see your details?</h3>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-brand-900/80">
                    Your profile is visible to the organisers of {{ $organisation?->name ?? 'your organisation' }} and to platform administrators. Organisers of other organisations cannot see you.
                </p>
            </section>
        </aside>
    </div>
@endsection
