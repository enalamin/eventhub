@extends('layouts.app')

@section('title', $staff->name)

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->manageableBy($user)->count();
    $isSelf = $staff->is($user);
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <a href="{{ route('admin.staff.index') }}" class="font-medium text-slate-600 hover:text-slate-900">Staff accounts</a>
        <span class="mx-1.5 text-slate-300">/</span>
        <span class="font-medium text-slate-800">{{ $staff->name }}</span>
    </p>
@endsection

@section('content')
    <x-page-header eyebrow="Staff account" :title="$staff->name" :subtitle="$staff->email">
        <x-slot:actions>
            <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary"><x-icon name="arrow-left" /> All staff</a>
            <a href="{{ route('admin.staff.edit', $staff) }}" class="btn btn-primary"><x-icon name="edit" /> Edit account</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-7 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Identity card --}}
            <section class="card overflow-hidden">
                <div class="relative h-24 bg-gradient-to-r from-brand-600 via-brand-500 to-accent-500">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
                </div>
                <div class="px-6 pb-6">
                    <div class="-mt-9 flex flex-wrap items-end justify-between gap-4">
                        <x-avatar :user="$staff" size="xl" class="!rounded-2xl ring-4 ring-white !text-2xl" />
                        <div class="flex flex-wrap items-center gap-2 pb-1">
                            <x-role-badge :role="$staff->role" />
                            <x-status-badge :status="$staff->status" />
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="text-xl font-bold text-slate-900">
                                {{ $staff->name }}
                                @if ($isSelf)<span class="ml-1 align-middle text-xs font-semibold text-brand-600">(you)</span>@endif
                            </h2>
                            <p class="mt-0.5 text-sm text-muted">{{ $staff->email }}</p>
                        </div>
                    </div>

                    <dl class="mt-6 grid gap-x-6 gap-y-5 border-t border-line pt-5 sm:grid-cols-2">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="mail" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Email address</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $staff->email }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="phone" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Phone</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $staff->phone ?: 'Not provided' }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="calendar" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Account created</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $staff->created_at?->format('F j, Y') }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500"><x-icon name="clock" class="w-4 h-4" /></span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Last updated</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $staff->updated_at?->diffForHumans() }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- What this account can do --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">What this account can access</h2>
                </div>
                <div class="card-body">
                    @if ($staff->isAdmin())
                        <p class="text-sm leading-relaxed text-slate-600">
                            As an <strong class="font-semibold text-slate-900">admin</strong>{{ $staff->organisation ? ' of '.$staff->organisation->name : '' }}, this account can create and manage admin and organiser accounts, suspend access, and view the organisation dashboard.
                        </p>
                    @else
                        <p class="text-sm leading-relaxed text-slate-600">
                            As an <strong class="font-semibold text-slate-900">organiser</strong> of {{ $staff->organisation?->name ?? 'their organisation' }}, this account can view and manage only the customers linked to that organisation. It cannot see staff accounts or other organisations' customers.
                        </p>
                    @endif
                </div>
            </section>
        </div>

        {{-- Sidebar: organisation + danger zone --}}
        <aside class="space-y-6">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Organisation</h2>
                </div>
                <div class="card-body">
                    @if ($staff->organisation)
                        <div class="flex items-center gap-3">
                            <x-org-avatar :organisation="$staff->organisation" size="lg" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $staff->organisation->name }}</p>
                                <p class="text-xs text-muted">{{ $staff->organisation->industry ?? 'No industry set' }}</p>
                            </div>
                        </div>
                        @if ($organisationStats)
                            <dl class="mt-5 grid grid-cols-2 gap-3">
                                <div class="rounded-xl border border-line bg-canvas px-3 py-3 text-center">
                                    <dt class="text-[0.6875rem] font-semibold uppercase tracking-wide text-muted">Customers</dt>
                                    <dd class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $organisationStats['customers'] }}</dd>
                                </div>
                                <div class="rounded-xl border border-line bg-canvas px-3 py-3 text-center">
                                    <dt class="text-[0.6875rem] font-semibold uppercase tracking-wide text-muted">Organisers</dt>
                                    <dd class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $organisationStats['organisers'] }}</dd>
                                </div>
                            </dl>
                        @endif
                    @else
                        <p class="text-sm text-muted">This is a platform-wide admin account. It is not tied to a single organisation.</p>
                    @endif
                </div>
            </section>

            @unless ($isSelf)
                <section class="card border-rose-100">
                    <div class="card-header border-rose-100">
                        <h2 class="card-title !text-rose-800">Account access</h2>
                    </div>
                    <div class="card-body space-y-3">
                        <form method="POST" action="{{ route('admin.staff.status', $staff) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn w-full {{ $staff->isActive() ? 'btn-danger-soft' : 'btn-success-soft' }}">
                                <x-icon :name="$staff->isActive() ? 'ban' : 'check-circle'" />
                                {{ $staff->isActive() ? 'Suspend this account' : 'Reactivate this account' }}
                            </button>
                        </form>
                        <p class="text-xs leading-relaxed text-muted">
                            @if ($staff->isActive())
                                Suspending signs them out immediately and blocks future sign ins. Their data is kept and can be restored at any time.
                            @else
                                This account is suspended. Reactivating restores their access immediately.
                            @endif
                        </p>

                        <div class="my-1 h-px bg-line"></div>

                        <form method="POST" action="{{ route('admin.staff.destroy', $staff) }}" data-confirm="Delete {{ $staff->name }}’s account? This cannot be undone.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost w-full !text-rose-600 hover:!bg-rose-50">
                                <x-icon name="trash" /> Delete account permanently
                            </button>
                        </form>
                    </div>
                </section>
            @endunless
        </aside>
    </div>
@endsection
