@extends('layouts.app')

@section('title', $customer->name)

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->customers()->where('organisation_id', $user->organisation_id ?? 0)->count();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <a href="{{ route('organiser.customers.index') }}" class="font-medium text-slate-600 hover:text-slate-900">Customers</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-medium text-slate-800">{{ $customer->name }}</span>
    </p>
@endsection

@section('content')
    <x-page-header eyebrow="Customer profile" :title="$customer->name" :subtitle="$customer->email">
        <x-slot:actions>
            <a href="{{ route('organiser.customers.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" /> All customers</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-7 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="card overflow-hidden">
            <div class="relative h-24 bg-gradient-to-r from-brand-600 via-brand-500 to-accent-500">
                <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
            </div>
            <div class="px-6 pb-6">
                <div class="-mt-9 flex flex-wrap items-end justify-between gap-4">
                    <x-avatar :user="$customer" size="xl" class="!rounded-2xl ring-4 ring-white !text-2xl" />
                    <div class="flex flex-wrap items-center gap-2 pb-1">
                        <span class="badge badge-neutral"><x-icon name="user" class="w-3 h-3" /> Customer</span>
                        <x-status-badge :status="$customer->status" />
                    </div>
                </div>

                <div class="mt-4">
                    <h2 class="text-xl font-bold text-slate-900">{{ $customer->name }}</h2>
                    <p class="mt-0.5 text-sm text-muted">{{ $customer->email }}</p>
                </div>

                <dl class="mt-6 grid gap-x-6 gap-y-5 border-t border-line pt-5 sm:grid-cols-2">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="mail" class="w-4 h-4" /></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-muted">Email address</dt>
                            <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $customer->email }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="phone" class="w-4 h-4" /></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-muted">Phone</dt>
                            <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $customer->phone ?: 'Not provided' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="calendar" class="w-4 h-4" /></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-muted">Joined organisation</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $customer->created_at?->format('F j, Y') }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="clock" class="w-4 h-4" /></span>
                        <div class="min-w-0">
                            <dt class="text-xs font-medium text-muted">Last updated</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $customer->updated_at?->diffForHumans() }}</dd>
                        </div>
                    </div>
                </dl>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Organisation</h2>
                </div>
                <div class="card-body">
                    <div class="flex items-center gap-3">
                        <x-org-avatar :organisation="$organisation" size="lg" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $organisation?->name ?? 'Not assigned' }}</p>
                            <p class="text-xs text-muted">{{ $organisation?->industry ?? 'Events' }}</p>
                        </div>
                    </div>
                    <p class="mt-4 text-xs leading-relaxed text-muted">
                        This customer is related to your organisation, which is why you can see their profile. Customers of other organisations are never visible to you.
                    </p>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Account access</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('organiser.customers.status', $customer) }}"
                        data-confirm="{{ $customer->isActive() ? 'Suspend '.$customer->name.'? They will be signed out and blocked from signing in.' : 'Reactivate '.$customer->name.'?' }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn w-full {{ $customer->isActive() ? 'btn-danger-soft' : 'btn-success-soft' }}">
                            <x-icon :name="$customer->isActive() ? 'ban' : 'check-circle'" />
                            {{ $customer->isActive() ? 'Suspend this customer' : 'Reactivate this customer' }}
                        </button>
                    </form>
                    <p class="mt-3 text-xs leading-relaxed text-muted">
                        @if ($customer->isActive())
                            Suspending blocks their sign in immediately and signs them out of any active session. You can reactivate them any time.
                        @else
                            This customer is suspended and cannot sign in. Reactivating restores their access immediately.
                        @endif
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
