@extends('layouts.app')

@section('title', 'My bookings')

@php
    $user = auth()->user();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">My account</span>
        <span class="mx-1.5 text-slate-300">/</span>
        Bookings
    </p>
@endsection

@section('content')
    <x-page-header
        eyebrow="My bookings"
        title="Bookings"
        subtitle="Every ticket you have bought, and where to find it."
    >
        <x-slot:actions>
            <a href="{{ route('events.index') }}" class="btn btn-primary"><x-icon name="calendar" /> Browse events</a>
        </x-slot:actions>
    </x-page-header>

    @if ($bookings->isEmpty())
        <div class="card mt-7">
            <x-empty-state icon="ticket" title="No bookings yet"
                description="When you book a place at an event it will appear here with your ticket reference.">
                <x-slot:action>
                    <a href="{{ route('events.index') }}" class="btn btn-primary btn-sm">Browse events</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <div class="mt-7 space-y-4">
            @foreach ($bookings as $booking)
                @php [$badgeClass, $badgeLabel] = $booking->status->badgeClasses(); @endphp
                <div class="card overflow-hidden">
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-4">
                            <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <x-icon name="ticket" class="w-5 h-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">
                                    <a href="{{ route('customer.bookings.show', $booking) }}" class="hover:text-brand-700">
                                        {{ $booking->event?->title ?? 'Event' }}
                                    </a>
                                </p>
                                <p class="mt-0.5 text-sm text-muted">{{ $booking->description() }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $booking->event?->organisation?->name ?? '' }}
                                    · Reference <span class="font-semibold text-slate-600">{{ $booking->reference }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                            <span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
                            <span class="text-sm font-bold tabular-nums text-slate-900">{{ $booking->formattedAmount() }}</span>
                            <a href="{{ route('customer.bookings.show', $booking) }}" class="btn btn-secondary btn-sm">
                                View ticket
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($bookings->hasPages())
            <div class="mt-6 flex flex-col items-center justify-between gap-3 sm:flex-row">
                <p class="text-xs text-muted">
                    Showing <span class="font-semibold text-slate-700">{{ $bookings->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $bookings->lastItem() }}</span> of <span class="font-semibold text-slate-700">{{ $bookings->total() }}</span> bookings
                </p>
                <div class="flex items-center gap-1">
                    @if ($bookings->onFirstPage())
                        <span class="btn btn-secondary btn-sm pointer-events-none opacity-40"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</span>
                    @else
                        <a href="{{ $bookings->previousPageUrl() }}" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="w-4 h-4" /> Prev</a>
                    @endif

                    @foreach ($bookings->getUrlRange(max(1, $bookings->currentPage() - 2), min($bookings->lastPage(), $bookings->currentPage() + 2)) as $page => $url)
                        <a href="{{ $url }}" class="btn btn-sm tabular-nums {{ $page === $bookings->currentPage() ? 'btn-primary' : 'btn-ghost' }}"
                            aria-label="Page {{ $page }}" @if($page === $bookings->currentPage()) aria-current="page" @endif>{{ $page }}</a>
                    @endforeach

                    @if ($bookings->hasMorePages())
                        <a href="{{ $bookings->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next <x-icon name="chevron-right" class="w-4 h-4" /></a>
                    @else
                        <span class="btn btn-secondary btn-sm pointer-events-none opacity-40">Next <x-icon name="chevron-right" class="w-4 h-4" /></span>
                    @endif
                </div>
            </div>
        @endif
    @endif
@endsection
