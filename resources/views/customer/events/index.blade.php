@extends('layouts.public')

@section('title', 'Browse events')

@section('content')
    <x-page-header
        eyebrow="Event catalogue"
        title="Upcoming events"
        subtitle="Published events from every organisation on EventHub. Sign in to book your place."
    />

    {{-- Filters --}}
    <form method="GET" action="{{ route('events.index') }}" class="mt-7 flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <x-icon name="search" class="w-[1.125rem] h-[1.125rem]" />
            </span>
            <input type="search" name="search" value="{{ $filters['search'] }}" class="form-input !pl-10"
                placeholder="Search events by title, summary or city…" aria-label="Search events">
        </div>

        @if ($organisations->isNotEmpty())
            <select name="organisation" class="form-select lg:w-56" aria-label="Filter by organisation" onchange="this.form.submit()">
                <option value="">All organisations</option>
                @foreach ($organisations as $organisation)
                    <option value="{{ $organisation->id }}" @selected($filters['organisation'] === (string) $organisation->id)>
                        {{ $organisation->name }}
                    </option>
                @endforeach
            </select>
        @endif

        <div class="flex items-center gap-2">
            <button type="submit" class="btn btn-secondary"><x-icon name="filter" /> Apply</button>
            @if ($filters['search'] || $filters['organisation'] || $filters['date'])
                <a href="{{ route('events.index') }}" class="btn btn-ghost">Clear</a>
            @endif
        </div>
    </form>

    {{-- Event grid --}}
    @if ($events->isEmpty())
        <div class="card mt-4">
            <x-empty-state icon="calendar"
                :title="($filters['search'] || $filters['organisation']) ? 'No events match your filters' : 'No published events yet'"
                :description="($filters['search'] || $filters['organisation'])
                    ? 'Try a different search term or clear the filters.'
                    : 'Published, upcoming events will appear here as soon as organisers release them.'"
            >
                <x-slot:action>
                    @if ($filters['search'] || $filters['organisation'])
                        <a href="{{ route('events.index') }}" class="btn btn-secondary btn-sm">Clear filters</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($events as $event)
                @include('events._card', ['event' => $event])
            @endforeach
        </div>

        @if ($events->hasPages())
            <div class="mt-6 flex flex-col items-center justify-between gap-3 sm:flex-row">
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
@endsection
