@extends('layouts.app')

@section('title', 'Dashboard')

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
        <span class="font-medium text-slate-700">{{ $user->isSuperAdmin() ? 'Platform administration' : 'Organisation administration' }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Dashboard
    </p>
@endsection

@section('content')
    <x-page-header
        :title="$user->isSuperAdmin() ? 'Platform overview' : 'Welcome back, '.$user->first_name"
        :eyebrow="'Admin dashboard'"
        :subtitle="$user->isSuperAdmin()
            ? 'A live snapshot of every organisation, admin and organiser on '.config('app.name').'.'
            : 'Here is how '.($organisation?->name ?? 'your organisation').' is doing today.'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary">
                <x-icon name="user-plus" /> Create account
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($user->isSuperAdmin())
        {{-- Super admin: platform-wide --}}
        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Organisations" :value="$stats['organisations']" icon="building" tone="brand" hint="Across the platform" />
            <x-stat-card label="Admins" :value="$stats['admins']" icon="shield" tone="amber" hint="Regular administrators" />
            <x-stat-card label="Organisers" :value="$stats['organisers']" icon="briefcase" tone="violet" hint="Looking after customers" />
            <x-stat-card label="Customers" :value="$stats['customers']" icon="users" tone="emerald" :hint="$stats['suspended'].' suspended'" :hint-tone="$stats['suspended'] > 0 ? 'warning' : 'muted'" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[1.25fr_1fr]">
            {{-- Organisations --}}
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Organisations</h2>
                        <p class="mt-0.5 text-xs text-muted">Ranked by number of customers</p>
                    </div>
                    <a href="{{ route('admin.staff.index') }}" class="btn btn-ghost btn-sm">All staff <x-icon name="arrow-right" class="w-4 h-4" /></a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($organisations as $organisation)
                        <li class="flex items-center gap-3.5 px-5 py-3.5">
                            <x-org-avatar :organisation="$organisation" size="md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $organisation->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $organisation->industry ?? 'No industry set' }}</p>
                            </div>
                            <div class="hidden text-right sm:block">
                                <p class="text-sm font-semibold tabular-nums text-slate-800">{{ $organisation->customers_count }}</p>
                                <p class="text-[0.6875rem] uppercase tracking-wide text-muted">Customers</p>
                            </div>
                            <div class="hidden text-right sm:block">
                                <p class="text-sm font-semibold tabular-nums text-slate-800">{{ $organisation->organisers_count }}</p>
                                <p class="text-[0.6875rem] uppercase tracking-wide text-muted">Organisers</p>
                            </div>
                            <a href="{{ route('admin.staff.index', ['organisation' => $organisation->id]) }}" class="btn btn-ghost btn-sm" aria-label="View staff for {{ $organisation->name }}">
                                <x-icon name="chevron-right" class="w-4 h-4" />
                            </a>
                        </li>
                    @empty
                        <li>
                            <x-empty-state icon="building" title="No organisations yet" description="Organisations appear here once customers or organisers are added to them." />
                        </li>
                    @endforelse
                </ul>
            </section>

            {{-- Recent accounts --}}
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recently added accounts</h2>
                        <p class="mt-0.5 text-xs text-muted">The newest sign ups across all roles</p>
                    </div>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($recent as $account)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-avatar :user="$account" size="md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $account->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $account->email }}</p>
                            </div>
                            <div class="text-right">
                                <x-role-badge :role="$account->role" />
                                <p class="mt-1 text-[0.6875rem] text-muted">{{ $account->created_at?->diffForHumans(short: true) }}</p>
                            </div>
                        </li>
                    @empty
                        <li>
                            <x-empty-state icon="users" title="Nothing here yet" description="New accounts will show up as they are created." />
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    @else
        {{-- Regular admin: organisation scope --}}
        <div class="mt-8 flex items-center gap-3.5 rounded-2xl border border-line bg-white p-4 shadow-card sm:p-5">
            <x-org-avatar :organisation="$organisation" size="lg" />
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Your organisation</p>
                <p class="truncate text-lg font-bold text-slate-900">{{ $organisation?->name ?? 'Unassigned organisation' }}</p>
            </div>
            @if ($organisation?->website)
                <a href="{{ $organisation->website }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm ml-auto hidden sm:inline-flex">
                    <x-icon name="globe" class="w-4 h-4" /> {{ parse_url($organisation->website, PHP_URL_HOST) }}
                </a>
            @endif
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Organisers" :value="$stats['organisers']" icon="briefcase" tone="violet" hint="Running events for you" />
            <x-stat-card label="Customers" :value="$stats['customers']" icon="users" tone="emerald" hint="All time" />
            <x-stat-card label="New in 30 days" :value="$stats['new_last_month']" icon="trending-up" tone="brand" hint="Recent customer sign ups" />
            <x-stat-card label="Suspended" :value="$stats['suspended']" icon="ban" tone="rose" :hint="$stats['suspended'] > 0 ? 'Needs your attention' : 'All accounts active'" :hint-tone="$stats['suspended'] > 0 ? 'warning' : 'positive'" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[1.25fr_1fr]">
            {{-- Team --}}
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Your team</h2>
                        <p class="mt-0.5 text-xs text-muted">Admins and organisers in {{ $organisation?->name ?? 'this organisation' }}</p>
                    </div>
                    <a href="{{ route('admin.staff.index') }}" class="btn btn-ghost btn-sm">Manage staff <x-icon name="arrow-right" class="w-4 h-4" /></a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($team as $member)
                        <li class="flex items-center gap-3.5 px-5 py-3.5">
                            <x-avatar :user="$member" size="md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $member->name }}@if ($member->is(auth()->user())) <span class="ml-1 text-xs font-medium text-brand-600">(you)</span>@endif</p>
                                <p class="truncate text-xs text-muted">{{ $member->email }}</p>
                            </div>
                            <x-status-badge :status="$member->status" class="hidden sm:inline-flex" />
                            <x-role-badge :role="$member->role" />
                        </li>
                    @empty
                        <li>
                            <x-empty-state icon="users" title="No team members yet" description="Create the first organiser to get started.">
                                <x-slot:action>
                                    <a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" /> Create organiser</a>
                                </x-slot:action>
                            </x-empty-state>
                        </li>
                    @endforelse
                </ul>
            </section>

            {{-- Recent customers --}}
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Latest customers</h2>
                        <p class="mt-0.5 text-xs text-muted">Most recent sign ups in your organisation</p>
                    </div>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($recentCustomers as $customer)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-avatar :user="$customer" size="md" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $customer->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $customer->email }}</p>
                            </div>
                            <div class="text-right">
                                <x-status-badge :status="$customer->status" />
                                <p class="mt-1 text-[0.6875rem] text-muted">{{ $customer->created_at?->diffForHumans(short: true) }}</p>
                            </div>
                        </li>
                    @empty
                        <li>
                            <x-empty-state icon="users" title="No customers yet" description="Customers who sign up for your organisation will appear here." />
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    @endif
@endsection
