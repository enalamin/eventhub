@extends('layouts.app')

@section('title', 'Booking '.$booking->reference)

@php
    [$badgeClass, $badgeLabel] = $booking->status->badgeClasses();
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">Bookings</span>
        <span class="mx-1.5 text-slate-300">/</span>
        {{ $booking->reference }}
    </p>
@endsection

@section('content')
    <a href="{{ route('customer.bookings.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-slate-900">
        <x-icon name="arrow-left" class="w-4 h-4" /> All bookings
    </a>

    <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            {{-- Ticket --}}
            <section class="card overflow-hidden">
                <div class="relative h-28 bg-gradient-to-br from-brand-600 via-brand-500 to-accent-500">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
                    <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-5">
                        <p class="text-xs font-semibold uppercase tracking-widest text-white/90">
                            {{ $booking->event?->organisation?->name ?? 'EventHub' }}
                        </p>
                        <span class="badge bg-white/90 {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ $booking->event?->title ?? 'Event' }}</h1>
                    <p class="mt-1.5 text-sm text-muted">{{ $booking->description() }}</p>

                    <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted">Reference</dt>
                            <dd class="mt-0.5 font-mono text-sm font-bold text-slate-900">{{ $booking->reference }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Booked on</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">
                                {{ $booking->booked_at?->format('j M Y, H:i') ?? 'Awaiting payment' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Tickets</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $booking->quantity }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted">Total paid</dt>
                            <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $booking->formattedAmount() }}</dd>
                        </div>
                        @if ($booking->occurrence)
                            <div>
                                <dt class="text-xs font-medium text-muted">Date</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $booking->occurrence->label() }}</dd>
                            </div>
                        @endif
                        @if ($booking->session)
                            <div>
                                <dt class="text-xs font-medium text-muted">Session</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">
                                    {{ $booking->session->title }} ({{ $booking->session->timeRange() }})
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            @if ($booking->isPending())
                <x-alert variant="warning">
                    <p class="font-semibold">Payment has not completed yet.</p>
                    <p class="mt-1 text-sm">
                        Your place is held while the payment is pending. Complete the checkout to confirm your ticket.
                    </p>
                </x-alert>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Event</h2>
                </div>
                <div class="card-body">
                    <div class="flex items-center gap-3">
                        <x-org-avatar :organisation="$booking->event?->organisation" size="md" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $booking->event?->organisation?->name ?? '—' }}</p>
                            <p class="truncate text-xs text-muted">{{ $booking->event?->scheduleSummary() }}</p>
                        </div>
                    </div>

                    @if ($booking->event?->venue || $booking->event?->city)
                        <p class="mt-4 text-sm text-slate-600">
                            <x-icon name="globe" class="w-4 h-4 inline text-slate-400" />
                            {{ collect([$booking->event?->venue, $booking->event?->city])->filter()->join(', ') }}
                        </p>
                    @endif

                    <a href="{{ route('events.show', $booking->event) }}" class="btn btn-secondary btn-sm mt-4 w-full">
                        View event page
                    </a>
                </div>
            </section>

            @if ($booking->isPending())
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Payment</h2>
                    </div>
                    <div class="card-body">
                        <p class="text-sm text-muted">
                            Your place is held for this booking. Complete the payment to confirm your ticket.
                        </p>
                        <form method="POST" action="{{ route('customer.bookings.pay', $booking) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm w-full">Pay now</button>
                        </form>
                    </div>
                </section>
            @endif

            @if ($booking->isPending())
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Cancel</h2>
                    </div>
                    <div class="card-body">
                        <p class="text-sm text-muted">Cancel this booking to release the place.</p>
                        <form method="POST" action="{{ route('customer.bookings.destroy', $booking) }}"
                            class="mt-3" data-confirm="Cancel booking {{ $booking->reference }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-soft btn-sm w-full">Cancel booking</button>
                        </form>
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
