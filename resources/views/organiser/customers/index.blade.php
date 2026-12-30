@extends('layouts.app')

@section('title', 'Customers')

@php
    $user = auth()->user();
    $sidebarCount = $stats['total'];
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">{{ $organisation?->name ?? 'Organiser workspace' }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Customers
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Customer directory"
        title="Customers"
        :subtitle="'Only customers linked to '.($organisation?->name ?? 'your organisation').' are shown here.'"
    >
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-card">
                <x-icon name="shield-check" class="w-4 h-4 text-brand-600" />
                Organisation-scoped view
            </span>
        </x-slot:actions>
    </x-page-header>

    {{-- Stats strip --}}
    <div class="mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'users', 'tone' => 'bg-brand-50 text-brand-600'],
            ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'check-circle', 'tone' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Suspended', 'value' => $stats['suspended'], 'icon' => 'ban', 'tone' => 'bg-rose-50 text-rose-600'],
            ['label' => 'New (30 days)', 'value' => $stats['new_last_month'], 'icon' => 'trending-up', 'tone' => 'bg-violet-50 text-violet-600'],
        ] as $stat)
            <div class="card flex items-center gap-3 p-4">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $stat['tone'] }}">
                    <x-icon :name="$stat['icon']" class="w-5 h-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-muted">{{ $stat['label'] }}</p>
                    <p class="text-xl font-bold tabular-nums leading-tight text-slate-900">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('organiser.customers.index') }}" class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <x-icon name="search" class="w-[1.125rem] h-[1.125rem]" />
            </span>
            <input type="search" name="search" value="{{ $filters['search'] }}" class="form-input !pl-10" placeholder="Search customers by name, email or phone…" aria-label="Search customers">
        </div>

        <select name="status" class="form-select lg:w-44" aria-label="Filter by status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <option value="active" @selected($filters['status'] === 'active')>Active</option>
            <option value="suspended" @selected($filters['status'] === 'suspended')>Suspended</option>
        </select>

        <select name="sort" class="form-select lg:w-44" aria-label="Sort customers" onchange="this.form.submit()">
            <option value="newest" @selected($filters['sort'] === 'newest')>Newest first</option>
            <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest first</option>
            <option value="name" @selected($filters['sort'] === 'name')>Name (A–Z)</option>
        </select>

        <div class="flex items-center gap-2">
            <button type="submit" class="btn btn-secondary"><x-icon name="filter" /> Apply</button>
            @if ($filters['search'] || $filters['status'] || $filters['sort'] !== 'newest')
                <a href="{{ route('organiser.customers.index') }}" class="btn btn-ghost">Clear</a>
            @endif
        </div>
    </form>

    {{-- Customer table --}}
    <div class="card mt-4 overflow-hidden">
        @if ($customers->isEmpty())
            <x-empty-state icon="users" :title="($filters['search'] || $filters['status']) ? 'No customers match your filters' : 'No customers yet'"
                :description="($filters['search'] || $filters['status'])
                    ? 'Try a different search term or clear the filters.'
                    : 'Customers who sign up and join '.($organisation?->name ?? 'your organisation').' will appear here.'">
                <x-slot:action>
                    @if ($filters['search'] || $filters['status'])
                        <a href="{{ route('organiser.customers.index') }}" class="btn btn-secondary btn-sm">Clear filters</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[44rem] text-left text-sm">
                    <thead class="border-b border-line bg-canvas/70">
                        <tr>
                            <th scope="col" class="table-head px-5 py-3 font-semibold">Customer</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Phone</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Joined</th>
                            <th scope="col" class="table-head px-5 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($customers as $customer)
                            <tr class="transition hover:bg-canvas/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$customer" size="md" />
                                        <div class="min-w-0">
                                            <a href="{{ route('organiser.customers.show', $customer) }}" class="block truncate font-semibold text-slate-900 hover:text-brand-700">{{ $customer->name }}</a>
                                            <p class="truncate text-xs text-muted">{{ $customer->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-[0.8125rem] text-slate-600">{{ $customer->phone ?: '—' }}</td>
                                <td class="px-4 py-3.5"><x-status-badge :status="$customer->status" /></td>
                                <td class="px-4 py-3.5">
                                    <p class="text-[0.8125rem] font-medium text-slate-700">{{ $customer->created_at?->format('M j, Y') }}</p>
                                    <p class="text-xs text-muted">{{ $customer->created_at?->diffForHumans(short: true) }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('organiser.customers.show', $customer) }}" class="btn btn-ghost btn-sm" aria-label="View {{ $customer->name }}">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        <form method="POST" action="{{ route('organiser.customers.status', $customer) }}"
                                            data-confirm="{{ $customer->isActive() ? 'Suspend '.$customer->name.'? They will be signed out and blocked from signing in.' : 'Reactivate '.$customer->name.'?' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm {{ $customer->isActive() ? 'hover:!text-rose-600' : 'hover:!text-emerald-600' }}"
                                                aria-label="{{ $customer->isActive() ? 'Suspend' : 'Reactivate' }} {{ $customer->name }}"
                                                title="{{ $customer->isActive() ? 'Suspend customer' : 'Reactivate customer' }}">
                                                <x-icon :name="$customer->isActive() ? 'ban' : 'check-circle'" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 sm:flex-row">
                    <p class="text-xs text-muted">
                        Showing <span class="font-semibold text-slate-700">{{ $customers->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $customers->lastItem() }}</span> of <span class="font-semibold text-slate-700">{{ $customers->total() }}</span> customers
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($customers->onFirstPage())
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</span>
                        @else
                            <a href="{{ $customers->previousPageUrl() }}" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</a>
                        @endif

                        @foreach ($customers->getUrlRange(max(1, $customers->currentPage() - 2), min($customers->lastPage(), $customers->currentPage() + 2)) as $page => $url)
                            <a href="{{ $url }}" class="btn btn-sm tabular-nums {{ $page === $customers->currentPage() ? 'btn-primary' : 'btn-ghost' }}" aria-label="Page {{ $page }}" @if($page === $customers->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        @endforeach

                        @if ($customers->hasMorePages())
                            <a href="{{ $customers->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next <x-icon name="chevron-right" class="w-4 h-4" /></a>
                        @else
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40">Next <x-icon name="chevron-right" class="w-4 h-4" /></span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection
