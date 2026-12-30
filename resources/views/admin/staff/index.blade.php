@extends('layouts.app')

@section('title', 'Staff accounts')

@php
    $user = auth()->user();
    $sidebarCount = \App\Models\User::query()->manageableBy($user)->count();

    $tabs = [
        ['key' => 'all', 'label' => 'All staff', 'count' => $counts['all'], 'params' => array_filter(['search' => $filters['search'], 'status' => $filters['status'], 'organisation' => $filters['organisation']])],
        ['key' => 'admin', 'label' => 'Admins', 'count' => $counts['admins'], 'params' => array_filter(['role' => 'admin', 'search' => $filters['search'], 'status' => $filters['status'], 'organisation' => $filters['organisation']])],
        ['key' => 'organiser', 'label' => 'Organisers', 'count' => $counts['organisers'], 'params' => array_filter(['role' => 'organiser', 'search' => $filters['search'], 'status' => $filters['status'], 'organisation' => $filters['organisation']])],
        ['key' => 'suspended', 'label' => 'Suspended', 'count' => $counts['suspended'], 'params' => array_filter(['status' => 'suspended', 'search' => $filters['search'], 'role' => $filters['role'], 'organisation' => $filters['organisation']])],
    ];

    $activeTab = match (true) {
        $filters['status'] === 'suspended' => 'suspended',
        $filters['role'] === 'admin' => 'admin',
        $filters['role'] === 'organiser' => 'organiser',
        default => 'all',
    };
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">{{ $user->isSuperAdmin() ? 'Platform administration' : 'Organisation administration' }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Staff accounts
    </p>
@endsection

@section('content')
    <x-page-header
        title="Staff accounts"
        :subtitle="$user->isSuperAdmin()
            ? 'Every admin and organiser on the platform. Customers are added by signing up instead.'
            : 'Admins and organisers in '.($user->organisation?->name ?? 'your organisation').'. Customers join by signing up.'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.staff.create') }}" class="btn btn-primary">
                <x-icon name="user-plus" /> Create account
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Tabs --}}
    <div class="mt-7 flex flex-wrap items-center gap-1.5 rounded-xl border border-line bg-white p-1.5 shadow-card">
        @foreach ($tabs as $tab)
            <a href="{{ route('admin.staff.index', $tab['params']) }}"
               class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $activeTab === $tab['key'] ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                {{ $tab['label'] }}
                <span class="rounded-md px-1.5 py-0.5 text-[0.6875rem] font-semibold tabular-nums {{ $activeTab === $tab['key'] ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('admin.staff.index') }}" class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center">
        @if ($filters['role']) <input type="hidden" name="role" value="{{ $filters['role'] }}"> @endif
        @if ($filters['status']) <input type="hidden" name="status" value="{{ $filters['status'] }}"> @endif

        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <x-icon name="search" class="w-[1.125rem] h-[1.125rem]" />
            </span>
            <input type="search" name="search" value="{{ $filters['search'] }}" class="form-input !pl-10" placeholder="Search by name or email…" aria-label="Search staff">
        </div>

        @if ($user->isSuperAdmin())
            <select name="organisation" class="form-select lg:w-56" aria-label="Filter by organisation" onchange="this.form.submit()">
                <option value="">All organisations</option>
                @foreach ($organisations as $organisation)
                    <option value="{{ $organisation->id }}" @selected((string) $filters['organisation'] === (string) $organisation->id)>{{ $organisation->name }}</option>
                @endforeach
            </select>
        @endif

        <div class="flex items-center gap-2">
            <button type="submit" class="btn btn-secondary"><x-icon name="filter" /> Apply</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.staff.index') }}" class="btn btn-ghost">Clear</a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="card mt-4 overflow-hidden">
        @if ($staff->isEmpty())
            <x-empty-state icon="users" title="No staff match your filters" :description="array_filter($filters) ? 'Try a different search term or clear the filters.' : 'Create an admin or organiser account to get started.'">
                <x-slot:action>
                    @if (array_filter($filters))
                        <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary btn-sm">Clear filters</a>
                    @else
                        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" /> Create account</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[46rem] text-left text-sm">
                    <thead class="border-b border-line bg-canvas/70">
                        <tr>
                            <th scope="col" class="table-head px-5 py-3 font-semibold">Account</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Role</th>
                            @if ($user->isSuperAdmin())
                                <th scope="col" class="table-head px-4 py-3 font-semibold">Organisation</th>
                            @endif
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="table-head px-4 py-3 text-right font-semibold">Added</th>
                            <th scope="col" class="table-head px-5 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($staff as $member)
                            <tr class="group transition hover:bg-canvas/60">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$member" size="md" />
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.staff.show', $member) }}" class="block truncate font-semibold text-slate-900 hover:text-brand-700">
                                                {{ $member->name }}
                                                @if ($member->is(auth()->user()))<span class="ml-1 text-xs font-medium text-brand-600">(you)</span>@endif
                                            </a>
                                            <p class="truncate text-xs text-muted">{{ $member->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5"><x-role-badge :role="$member->role" /></td>

                                @if ($user->isSuperAdmin())
                                    <td class="px-4 py-3.5">
                                        @if ($member->organisation)
                                            <div class="flex items-center gap-2">
                                                <x-org-avatar :organisation="$member->organisation" size="sm" />
                                                <div class="min-w-0">
                                                    <p class="truncate text-[0.8125rem] font-medium text-slate-800">{{ $member->organisation->name }}</p>
                                                    <p class="text-xs text-muted">{{ $member->organisation_customers_count }} customers</p>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-xs text-muted">Platform-wide</span>
                                        @endif
                                    </td>
                                @endif

                                <td class="px-4 py-3.5"><x-status-badge :status="$member->status" /></td>

                                <td class="px-4 py-3.5 text-right">
                                    <span class="text-xs text-muted" title="{{ $member->created_at?->format('M j, Y H:i') }}">{{ $member->created_at?->diffForHumans(short: true) }}</span>
                                </td>

                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.staff.show', $member) }}" class="btn btn-ghost btn-sm" aria-label="View {{ $member->name }}">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        <a href="{{ route('admin.staff.edit', $member) }}" class="btn btn-ghost btn-sm" aria-label="Edit {{ $member->name }}">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </a>

                                        @unless ($member->is(auth()->user()))
                                            <form method="POST" action="{{ route('admin.staff.status', $member) }}" class="inline-flex">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-ghost btn-sm {{ $member->isActive() ? 'hover:!text-rose-600' : 'hover:!text-emerald-600' }}"
                                                    aria-label="{{ $member->isActive() ? 'Suspend' : 'Reactivate' }} {{ $member->name }}"
                                                    title="{{ $member->isActive() ? 'Suspend account' : 'Reactivate account' }}">
                                                    <x-icon :name="$member->isActive() ? 'ban' : 'check-circle'" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($staff->hasPages())
                <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 sm:flex-row">
                    <p class="text-xs text-muted">
                        Showing <span class="font-semibold text-slate-700">{{ $staff->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $staff->lastItem() }}</span> of <span class="font-semibold text-slate-700">{{ $staff->total() }}</span> accounts
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($staff->onFirstPage())
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</span>
                        @else
                            <a href="{{ $staff->previousPageUrl() }}" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</a>
                        @endif

                        @foreach (range(1, $staff->lastPage()) as $page)
                            <a href="{{ $staff->url($page) }}" class="btn btn-sm tabular-nums {{ $page === $staff->currentPage() ? 'btn-primary' : 'btn-ghost' }}" aria-label="Page {{ $page }}" @if($page === $staff->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        @endforeach

                        @if ($staff->hasMorePages())
                            <a href="{{ $staff->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next <x-icon name="chevron-right" class="w-4 h-4" /></a>
                        @else
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40">Next <x-icon name="chevron-right" class="w-4 h-4" /></span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection
