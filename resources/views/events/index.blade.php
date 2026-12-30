@extends('layouts.app')

@section('title', 'Events')

@php
    $user = auth()->user();
    $sidebarCount = $stats['total'];
    $isSuperAdmin = $user->isSuperAdmin();
    $prefix = $portal.'.events';
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">{{ $isSuperAdmin ? 'All organisations' : ($user->organisation?->name ?? 'Events') }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Events
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="Event management"
        title="Events"
        :subtitle="$isSuperAdmin
            ? 'Every event on the platform. Choose an organisation when you create one.'
            : 'Create and publish events for '.($user->organisation?->name ?? 'your organisation').'. Customers see published, upcoming events only.'"
    >
        <x-slot:actions>
            <a href="{{ route($prefix.'.create') }}" class="btn btn-primary">
                <x-icon name="plus" /> New event
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Stats strip --}}
    <div class="mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Total events', 'value' => $stats['total'], 'icon' => 'calendar', 'tone' => 'bg-brand-50 text-brand-600'],
            ['label' => 'Published', 'value' => $stats['published'], 'icon' => 'check-circle', 'tone' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Drafts', 'value' => $stats['drafts'], 'icon' => 'edit', 'tone' => 'bg-amber-50 text-amber-600'],
            ['label' => 'Upcoming', 'value' => $stats['upcoming'], 'icon' => 'clock', 'tone' => 'bg-violet-50 text-violet-600'],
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
    <form method="GET" action="{{ route($prefix.'.index') }}" class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <x-icon name="search" class="w-[1.125rem] h-[1.125rem]" />
            </span>
            <input type="search" name="search" value="{{ $filters['search'] }}" class="form-input !pl-10"
                placeholder="Search events by title, venue or city…" aria-label="Search events">
        </div>

        @if ($isSuperAdmin && $organisations->isNotEmpty())
            <select name="organisation" class="form-select lg:w-52" aria-label="Filter by organisation" onchange="this.form.submit()">
                <option value="">All organisations</option>
                @foreach ($organisations as $organisation)
                    <option value="{{ $organisation->id }}" @selected($filters['organisation'] === (string) $organisation->id)>{{ $organisation->name }}</option>
                @endforeach
            </select>
        @endif

        <select name="status" class="form-select lg:w-44" aria-label="Filter by status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
            <option value="published" @selected($filters['status'] === 'published')>Published</option>
            <option value="cancelled" @selected($filters['status'] === 'cancelled')>Cancelled</option>
            <option value="completed" @selected($filters['status'] === 'completed')>Completed</option>
        </select>

        <select name="recurrence" class="form-select lg:w-48" aria-label="Filter by recurrence" onchange="this.form.submit()">
            <option value="">Any schedule</option>
            <option value="none" @selected($filters['recurrence'] === 'none')>One-off</option>
            <option value="weekly" @selected($filters['recurrence'] === 'weekly')>Weekly</option>
            <option value="monthly" @selected($filters['recurrence'] === 'monthly')>Monthly</option>
            <option value="custom" @selected($filters['recurrence'] === 'custom')>Custom interval</option>
        </select>

        <div class="flex items-center gap-2">
            <button type="submit" class="btn btn-secondary"><x-icon name="filter" /> Apply</button>
            @if ($filters['search'] || $filters['status'] || $filters['recurrence'] || $filters['organisation'])
                <a href="{{ route($prefix.'.index') }}" class="btn btn-ghost">Clear</a>
            @endif
        </div>
    </form>

    {{-- Event table --}}
    <div class="card mt-4 overflow-hidden">
        @if ($events->isEmpty())
            <x-empty-state icon="calendar"
                :title="($filters['search'] || $filters['status'] || $filters['recurrence']) ? 'No events match your filters' : 'No events yet'"
                :description="($filters['search'] || $filters['status'] || $filters['recurrence'])
                    ? 'Try a different search term or clear the filters.'
                    : 'Create your first event to start selling places. It can run once or repeat on a schedule.'"
            >
                <x-slot:action>
                    @if ($filters['search'] || $filters['status'] || $filters['recurrence'])
                        <a href="{{ route($prefix.'.index') }}" class="btn btn-secondary btn-sm">Clear filters</a>
                    @else
                        <a href="{{ route($prefix.'.create') }}" class="btn btn-primary btn-sm">Create an event</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] text-left text-sm">
                    <thead class="border-b border-line bg-canvas/70">
                        <tr>
                            <th scope="col" class="table-head px-5 py-3 font-semibold">Event</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Schedule</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Price</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Bookings</th>
                            <th scope="col" class="table-head px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="table-head px-5 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($events as $event)
                            @php [$badgeClass, $badgeLabel] = $event->status->badgeClasses(); @endphp
                            <tr class="transition hover:bg-canvas/60">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route($prefix.'.show', $event) }}" class="block truncate font-semibold text-slate-900 hover:text-brand-700">
                                        {{ $event->title }}
                                    </a>
                                    <p class="truncate text-xs text-muted">
                                        {{ $event->organisation?->name ?? '—' }}
                                        @if ($event->city) · {{ $event->city }} @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="text-[0.8125rem] font-medium text-slate-700">{{ $event->scheduleSummary() }}</p>
                                    <p class="text-xs text-muted">{{ $event->recurrence_type->label() }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-[0.8125rem] text-slate-600">
                                    {{ $event->price_cents > 0 ? $event->formatAmount($event->price_cents) : 'Free' }}
                                </td>
                                <td class="px-4 py-3.5 text-[0.8125rem] tabular-nums text-slate-600">{{ $event->bookings_count }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route($prefix.'.show', $event) }}" class="btn btn-ghost btn-sm" aria-label="View {{ $event->title }}">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        <a href="{{ route($prefix.'.edit', $event) }}" class="btn btn-ghost btn-sm" aria-label="Edit {{ $event->title }}">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($events->hasPages())
                <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 sm:flex-row">
                    <p class="text-xs text-muted">
                        Showing <span class="font-semibold text-slate-700">{{ $events->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $events->lastItem() }}</span> of <span class="font-semibold text-slate-700">{{ $events->total() }}</span> events
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($events->onFirstPage())
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</span>
                        @else
                            <a href="{{ $events->previousPageUrl() }}" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</a>
                        @endif

                        @foreach ($events->getUrlRange(max(1, $events->currentPage() - 2), min($events->lastPage(), $events->currentPage() + 2)) as $page => $url)
                            <a href="{{ $url }}" class="btn btn-sm tabular-nums {{ $page === $events->currentPage() ? 'btn-primary' : 'btn-ghost' }}"
                                aria-label="Page {{ $page }}" @if($page === $events->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                        @endforeach

                        @if ($events->hasMorePages())
                            <a href="{{ $events->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next <x-icon name="chevron-right" class="w-4 h-4" /></a>
                        @else
                            <span class="btn btn-secondary btn-sm pointer-events-none opacity-40">Next <x-icon name="chevron-right" class="w-4 h-4" /></span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>
@endsection
