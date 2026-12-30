@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->customers()->where('organisation_id', $user->organisation_id ?? 0)->count();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">{{ $organisation?->name ?? 'Organiser workspace' }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Dashboard
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Organiser dashboard"
        :title="'Welcome back, '.$user->first_name"
        :subtitle="'You are looking after the customers of '.($organisation?->name ?? 'your organisation').'. You only see customers linked to this organisation.'"
    >
        <x-slot:actions>
            <a href="{{ route('organiser.customers.index') }}" class="btn btn-primary">
                <x-icon name="users" /> View customers
            </a>
        </x-slot:actions>
    </x-page-header>

    @if (! $organisation)
        <x-alert variant="warning" class="mt-7">
            Your account is not linked to an organisation yet. Ask your administrator to assign you to one so your customers appear here.
        </x-alert>
    @endif

    {{-- Organisation banner --}}
    <div class="mt-7 flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-card sm:p-5">
        <x-org-avatar :organisation="$organisation" size="lg" />
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Organisation</p>
            <p class="truncate text-lg font-bold text-slate-900">{{ $organisation?->name ?? 'Not assigned' }}</p>
            <p class="mt-0.5 text-xs text-muted">{{ $organisation?->industry ?? 'Events' }}{{ $organisation?->website ? ' · '.parse_url($organisation->website, PHP_URL_HOST) : '' }}</p>
        </div>
        <div class="flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-emerald-800">
            <x-icon name="shield-check" class="w-4 h-4" />
            <span class="text-xs font-semibold">Scoped to your organisation</span>
        </div>
    </div>

    {{-- Stats --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total customers" :value="$stats['customers']" icon="users" tone="brand" hint="Related to your organisation" />
        <x-stat-card label="Active customers" :value="$stats['active']" icon="check-circle" tone="emerald" hint="Able to sign in" />
        <x-stat-card label="New in 30 days" :value="$stats['new_last_month']" icon="trending-up" tone="violet" hint="Recently joined" />
        <x-stat-card label="Suspended" :value="$stats['suspended']" icon="ban" tone="rose" :hint="$stats['suspended'] > 0 ? 'Access is blocked' : 'None suspended'" :hint-tone="$stats['suspended'] > 0 ? 'warning' : 'muted'" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        {{-- Growth chart --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Customer growth</h2>
                    <p class="mt-0.5 text-xs text-muted">New customers who joined over the last six months</p>
                </div>
                <span class="badge badge-brand"><x-icon name="trending-up" class="w-3 h-3" /> Last 6 months</span>
            </div>
            <div class="card-body">
                <div class="flex h-48 items-end gap-3 sm:gap-4">
                    @foreach ($monthly as $month)
                        @php $height = max(6, round(($month['count'] / $maxMonthly) * 100)); @endphp
                        <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-xs font-semibold tabular-nums text-slate-700">{{ $month['count'] }}</span>
                            <div class="relative flex w-full max-w-[3.25rem] items-end justify-center" style="height: calc(100% - 2.6rem)">
                                <div class="w-full rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-300 group-hover:from-brand-700 group-hover:to-brand-500" style="height: {{ $height }}%"></div>
                            </div>
                            <span class="text-[0.6875rem] font-semibold uppercase tracking-wide text-muted">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Recent customers --}}
        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Recently joined</h2>
                    <p class="mt-0.5 text-xs text-muted">The newest customers of {{ $organisation?->name ?? 'your organisation' }}</p>
                </div>
                <a href="{{ route('organiser.customers.index') }}" class="btn btn-ghost btn-sm">View all <x-icon name="arrow-right" class="w-4 h-4" /></a>
            </div>
            <ul class="divide-y divide-line">
                @forelse ($recentCustomers as $customer)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <x-avatar :user="$customer" size="md" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('organiser.customers.show', $customer) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $customer->name }}</a>
                            <p class="truncate text-xs text-muted">{{ $customer->email }}</p>
                        </div>
                        <div class="text-right">
                            <x-status-badge :status="$customer->status" />
                            <p class="mt-1 text-[0.6875rem] text-muted">{{ $customer->created_at?->diffForHumans(short: true) }}</p>
                        </div>
                    </li>
                @empty
                    <li>
                        <x-empty-state icon="users" title="No customers yet" :description="'Customers who sign up and join '.($organisation?->name ?? 'your organisation').' will appear here.'" />
                    </li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
