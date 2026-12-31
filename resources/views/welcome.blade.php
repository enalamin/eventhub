@extends('layouts.guest')

@section('title', config('app.name').' · Event operations, simplified')

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -left-32 -top-32 h-[30rem] w-[30rem] rounded-full bg-brand-600/40 blur-3xl"></div>
            <div class="absolute -right-24 top-10 h-[26rem] w-[26rem] rounded-full bg-accent-600/30 blur-3xl"></div>
            <div class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 28px 28px;"></div>
        </div>

        <div class="relative mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24 lg:px-8 lg:py-28">
            <div class="grid items-center gap-14 lg:grid-cols-[1.05fr_0.95fr]">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold text-brand-100 backdrop-blur">
                        <x-icon name="sparkles" class="w-3.5 h-3.5 text-brand-200" />
                        Role-based access · Multi-organisation
                    </span>

                    <h1 class="mt-6 text-4xl font-bold leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.4rem]">
                        Run every event with the
                        <span class="bg-gradient-to-r from-brand-200 via-accent-400 to-brand-200 bg-clip-text text-transparent">right people in the know</span>
                    </h1>

                    <p class="mt-6 max-w-xl text-[1.0625rem] leading-relaxed text-brand-100/90">
                        {{ config('app.name') }} brings administrators, organisers and customers of each organisation into one polished workspace — with sign up built in and access carefully scoped.
                    </p>

                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <a href="{{ route('events.index') }}" class="btn btn-lg bg-white !text-brand-800 hover:!bg-brand-50 shadow-lg shadow-brand-950/40">
                            Browse events
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-lg border-white/20 bg-white/10 !text-white backdrop-blur hover:bg-white/20">
                            Create a customer account
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-lg border-white/20 bg-white/10 !text-white backdrop-blur hover:bg-white/20">
                            Sign in
                        </a>
                    </div>

                    <dl class="mt-12 grid max-w-lg grid-cols-3 gap-6 border-t border-white/10 pt-8">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-widest text-brand-300">Sign up</dt>
                            <dd class="mt-1 text-sm text-brand-100">Customers self-register in seconds</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-widest text-brand-300">Scope</dt>
                            <dd class="mt-1 text-sm text-brand-100">Organisers see only their customers</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-widest text-brand-300">Control</dt>
                            <dd class="mt-1 text-sm text-brand-100">Admins manage staff accounts</dd>
                        </div>
                    </dl>
                </div>

                {{-- Decorative product preview --}}
                <div class="relative hidden lg:block" aria-hidden="true">
                    <div class="absolute -inset-6 rounded-[2rem] bg-gradient-to-br from-white/15 to-white/0 blur-2xl"></div>
                    <div class="relative rotate-[1.5deg] rounded-2xl border border-white/15 bg-white p-5 text-slate-800 shadow-2xl shadow-brand-950/50">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Brightwave Events</p>
                                <p class="mt-1 text-lg font-bold text-slate-900">Customer directory</p>
                            </div>
                            <span class="badge badge-active"><span class="badge-dot"></span> 14 active</span>
                        </div>

                        <div class="mt-5 space-y-2.5">
                            @foreach ([
                                ['Ethan Carter', 'ethan.carter@example.com', 'Active', 1],
                                ['Sofia Rossi', 'sofia.rossi@example.com', 'Active', 4],
                                ['Chloé Dubois', 'chloe.dubois@example.com', 'Active', 5],
                                ['Oliver Smith', 'oliver.smith@example.com', 'Suspended', 2],
                            ] as [$name, $email, $status, $colour])
                                <div class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-3 py-2.5">
                                    <span class="avatar avatar-{{ $colour }} w-9 h-9 text-[0.7rem]">{{ mb_strtoupper(mb_substr($name, 0, 1).mb_substr(explode(' ', trim($name))[1] ?? '', 0, 1)) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $name }}</p>
                                        <p class="truncate text-xs text-muted">{{ $email }}</p>
                                    </div>
                                    <span class="badge {{ $status === 'Active' ? 'badge-active' : 'badge-suspended' }}"><span class="badge-dot"></span>{{ $status }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Upcoming events --}}
    <section class="border-y border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">What's on</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Upcoming events</h2>
                <p class="mt-4 text-[0.9375rem] leading-relaxed text-muted">
                    Published events from every organisation on EventHub. Browse the dates, pick a session and book your place.
                </p>
            </div>

            @if ($events->isNotEmpty())
                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($events as $event)
                        @include('events._card', ['event' => $event])
                    @endforeach
                </div>

                <div class="mt-10 text-center">
                    <a href="{{ route('events.index') }}" class="btn btn-lg btn-primary">
                        Browse all events <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            @else
                <div class="card mt-12">
                    <x-empty-state icon="calendar"
                        title="No published events yet"
                        description="As soon as an organiser publishes an event it will appear here. Check back soon." />
                </div>
            @endif
        </div>
    </section>

    {{-- Roles --}}
    <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">Built for three kinds of people</p>
            <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Every role gets exactly the view it needs</h2>
            <p class="mt-4 text-[0.9375rem] leading-relaxed text-muted">
                Access is enforced on the server, not just hidden in the interface. People only ever see what they are meant to see.
            </p>
        </div>

        <div class="mt-14 grid gap-6 md:grid-cols-3">
            {{-- Admins --}}
            <article class="card relative flex flex-col p-7">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                    <x-icon name="shield" class="w-6 h-6" />
                </span>
                <h3 class="mt-5 text-lg font-bold text-slate-900">Admins &amp; Super Admin</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">
                    Create and manage admin and organiser accounts, suspend access instantly, and keep an eye on how every organisation is growing.
                </p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                    @foreach (['Create admins and organisers', 'Suspend or reactivate accounts', 'Super admin sees the whole platform', 'Regular admins stay within their organisation'] as $item)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check-circle" class="w-4 h-4 mt-0.5 flex-none text-brand-600" stroke-width="2.2" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('login') }}" class="mt-7 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
                    Sign in to the admin area <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </article>

            {{-- Organisers --}}
            <article class="card relative flex flex-col p-7">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    <x-icon name="briefcase" class="w-6 h-6" />
                </span>
                <h3 class="mt-5 text-lg font-bold text-slate-900">Organisers</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">
                    See exactly the customers who belong to your organisation — and nobody else's. Search, browse and manage their status.
                </p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                    @foreach (['Customer list scoped to your organisation', 'Search, filter and sort customers', 'Suspend or reactivate customers', 'Monthly growth at a glance'] as $item)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check-circle" class="w-4 h-4 mt-0.5 flex-none text-brand-600" stroke-width="2.2" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('login') }}" class="mt-7 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
                    Sign in to your workspace <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </article>

            {{-- Customers --}}
            <article class="card relative flex flex-col p-7">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <x-icon name="ticket" class="w-6 h-6" />
                </span>
                <h3 class="mt-5 text-lg font-bold text-slate-900">Customers</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">
                    Sign up in seconds, join your organisation (or start a new one), and keep your details and password up to date.
                </p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                    @foreach (['Self-service sign up', 'Join an existing organisation or create one', 'Manage your profile and password', 'Clean, simple account dashboard'] as $item)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check-circle" class="w-4 h-4 mt-0.5 flex-none text-brand-600" stroke-width="2.2" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800">
                    Create your account <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </article>
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-y border-line bg-white">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr] lg:items-start">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">How it works</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">From sign up to scoped access in three steps</h2>
                    <p class="mt-4 text-[0.9375rem] leading-relaxed text-muted">
                        The super admin seeds the platform. Admins build the team. Organisers look after their own customers.
                    </p>
                </div>

                <ol class="relative space-y-8 border-l border-line pl-8">
                    @foreach ([
                        ['Super admin is ready from day one', 'A single preseeded super admin signs in and has full platform access — no setup wizard required.'],
                        ['Admins create organisers and admins', 'Staff accounts are never self-registered. An admin creates each organiser and assigns them to an organisation.'],
                        ['Customers sign up and join an organisation', 'Customers register through the public sign up form, pick their organisation, and appear only in that organisation\'s organiser view.'],
                    ] as $index => [$title, $copy])
                        <li class="relative">
                            <span class="absolute -left-[2.6rem] flex h-8 w-8 items-center justify-center rounded-full border-4 border-white bg-brand-600 text-xs font-bold text-white shadow">{{ $index + 1 }}</span>
                            <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $copy }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl bg-brand-950 px-6 py-14 text-center text-white sm:px-12">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -left-20 -top-24 h-80 w-80 rounded-full bg-brand-600/40 blur-3xl"></div>
                <div class="absolute -bottom-28 -right-16 h-96 w-96 rounded-full bg-accent-600/30 blur-3xl"></div>
            </div>
            <div class="relative">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Ready to join your organisation?</h2>
                <p class="mx-auto mt-4 max-w-xl text-[0.9375rem] text-brand-100/90">
                    Create a customer account in under a minute. Organisers and admins are invited by their team.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('register') }}" class="btn btn-lg bg-white !text-brand-800 hover:!bg-brand-50">
                        Create account <x-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-lg border-white/20 bg-white/10 !text-white hover:bg-white/20">
                        I already have an account
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
