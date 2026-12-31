@extends('layouts.public')

@section('title', $event->title)
@section('description', $event->summary ?? $event->title)

@php
    $user = auth()->user();
    $isCustomer = $user?->isCustomer() ?? false;
    $alreadyBooked = $bookings->count();
@endphp

@section('content')
    @if (request()->query('checkout') === 'cancelled')
        <x-alert variant="info" class="mb-5">
            Your payment was cancelled. Nothing has been charged and your booking is still waiting for payment.
        </x-alert>
    @endif

    <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-slate-900">
        <x-icon name="arrow-left" class="w-4 h-4" /> All events
    </a>

    <div class="mt-5 grid gap-8 lg:grid-cols-[1fr_22rem]">
        <div class="min-w-0">
            {{-- Hero --}}
            <div class="card overflow-hidden">
                <div class="relative h-40 bg-gradient-to-br from-brand-600 via-brand-500 to-accent-500">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
                    <div class="absolute inset-x-0 bottom-0 flex flex-wrap items-end justify-between gap-3 p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge bg-white/90 text-brand-800">{{ $event->recurrence_type->label() }}</span>
                            <span class="badge bg-white/90 text-slate-700">
                                {{ $event->occurrences->count() }} date(s)
                            </span>
                        </div>
                        <span class="badge bg-white/90 {{ $event->price_cents > 0 ? 'text-slate-700' : 'text-emerald-700' }}">
                            {{ $event->price_cents > 0 ? $event->formatAmount($event->price_cents) : 'Free' }}
                        </span>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">
                        {{ $event->organisation?->name ?? '' }}
                    </p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $event->title }}</h1>

                    @if ($event->summary)
                        <p class="mt-2.5 text-base text-muted">{{ $event->summary }}</p>
                    @endif

                    @if ($event->description)
                        <p class="mt-5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $event->description }}</p>
                    @endif

                    <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="globe" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Location</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">
                                    {{ collect([$event->venue, $event->city, $event->address])->filter()->join(', ') ?: 'To be confirmed' }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="calendar" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Dates</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->scheduleSummary() }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Dates and sessions --}}
            <section class="mt-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-slate-900">Choose a date</h2>
                    <p class="text-xs text-muted">{{ $event->occurrences->count() }} date(s) available</p>
                </div>

                @if ($event->occurrences->isEmpty())
                    <div class="card mt-3">
                        <x-empty-state icon="calendar" title="No dates available"
                            description="The organiser has not released any dates for this event yet." />
                    </div>
                @else
                    <div class="mt-3 space-y-4">
                        @foreach ($event->occurrences as $occurrence)
                            @php $remaining = $occurrence->remainingCapacity(); @endphp
                            <div class="card overflow-hidden">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/60 px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                            <x-icon name="calendar" class="w-4 h-4" />
                                        </span>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900">{{ $occurrence->label() }}</p>
                                            <p class="text-xs text-muted">
                                                @if ($remaining !== null)
                                                    {{ $remaining }} of {{ $occurrence->capacity }} places left
                                                @else
                                                    Places available
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if ($isCustomer)
                                        <form method="POST" action="{{ route('customer.events.book', $event) }}">
                                            @csrf
                                            <input type="hidden" name="occurrence_id" value="{{ $occurrence->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-secondary btn-sm" @disabled($remaining === 0)>
                                                <x-icon name="ticket" class="w-4 h-4" /> Book this date
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if ($occurrence->sessions->isEmpty())
                                    <p class="px-5 py-4 text-sm text-muted">No time slots on this date — the whole day is the event.</p>
                                @else
                                    <ul class="divide-y divide-line">
                                        @foreach ($occurrence->sessions as $session)
                                            @php $sessionRemaining = $session->remainingCapacity(); @endphp
                                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-slate-900">{{ $session->title }}</p>
                                                    @if ($session->description)
                                                        <p class="mt-0.5 text-xs text-muted">{{ $session->description }}</p>
                                                    @endif
                                                    <p class="mt-1 text-xs text-muted">
                                                        <x-icon name="clock" class="w-3 h-3 inline" /> {{ $session->timeRange() }}
                                                        @if ($sessionRemaining !== null)
                                                            · {{ $sessionRemaining }} of {{ $session->capacity }} left
                                                        @endif
                                                    </p>
                                                </div>

                                                <div class="flex items-center gap-3">
                                                    <span class="text-sm font-semibold tabular-nums text-slate-700">
                                                        {{ $session->price_cents > 0 ? $event->formatAmount($session->price_cents) : ($event->price_cents > 0 ? $event->formatAmount($event->price_cents) : 'Free') }}
                                                    </span>
                                                    @if ($isCustomer)
                                                        <form method="POST" action="{{ route('customer.events.book', $event) }}">
                                                            @csrf
                                                            <input type="hidden" name="occurrence_id" value="{{ $occurrence->id }}">
                                                            <input type="hidden" name="session_id" value="{{ $session->id }}">
                                                            <input type="hidden" name="quantity" value="1">
                                                            <button type="submit" class="btn btn-primary btn-sm" @disabled($sessionRemaining === 0)>
                                                                Book
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-5">
            <section class="card p-5 lg:sticky lg:top-6">
                <h2 class="text-sm font-bold text-slate-900">Book your place</h2>

                <div class="mt-4 space-y-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-muted">Ticket price</span>
                        <span class="text-lg font-bold tabular-nums text-slate-900">
                            {{ $event->price_cents > 0 ? $event->formatAmount($event->price_cents) : 'Free' }}
                        </span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-muted">Maximum per order</span>
                        <span class="text-sm font-semibold tabular-nums text-slate-800">{{ $event->max_per_order }}</span>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="text-sm text-muted">Your bookings</span>
                        <span class="text-sm font-semibold tabular-nums text-slate-800">{{ $alreadyBooked }}</span>
                    </div>
                </div>

                @if ($isCustomer)
                    <form method="POST" action="{{ route('customer.events.book', $event) }}" class="mt-5 space-y-3">
                        @csrf
                        <div>
                            <label for="selection" class="form-label">Selection</label>
                            <select name="selection" id="selection" class="form-select">
                                <option value="">Whole event</option>
                                @foreach ($event->occurrences as $occurrence)
                                    <option value="{{ $occurrence->id }}:">All of {{ $occurrence->label() }}</option>
                                    @foreach ($occurrence->sessions as $session)
                                        <option value="{{ $occurrence->id }}:{{ $session->id }}">
                                            {{ $occurrence->label() }} — {{ $session->title }} ({{ $session->timeRange() }})
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="quantity" class="form-label">Tickets</label>
                            <input type="number" name="quantity" id="quantity" value="1" min="1" max="{{ $event->max_per_order }}"
                                class="form-input">
                            @error('quantity') <p class="form-error">{{ $message }}</p> @enderror
                        </div>

                        @error('event') <p class="form-error">{{ $message }}</p> @enderror
                        @error('occurrence') <p class="form-error">{{ $message }}</p> @enderror
                        @error('session') <p class="form-error">{{ $message }}</p> @enderror

                        <button type="submit" class="btn btn-primary w-full">
                            <x-icon name="ticket" /> Continue to payment
                        </button>
                    </form>

                    <p class="mt-3 text-xs text-muted">
                        You will be taken to a secure checkout to pay. Your place is held once the payment succeeds.
                    </p>
                @elseif ($user)
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Only customer accounts can book events. You are signed in as a {{ strtolower($user->role->label()) }}.
                    </div>
                @else
                    <div class="mt-5 space-y-2">
                        <a href="{{ route('login') }}" class="btn btn-primary w-full">Sign in to book</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary w-full">Create a customer account</a>
                    </div>
                @endif
            </section>

            @if ($alreadyBooked > 0)
                <section class="card p-5">
                    <h2 class="text-sm font-bold text-slate-900">You have {{ $alreadyBooked }} booking(s)</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($bookings as $booking)
                            <li class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate text-muted">{{ $booking->description() }}</span>
                                <a href="{{ route('customer.bookings.show', $booking) }}" class="flex-none text-xs font-semibold text-brand-700 hover:text-brand-800">
                                    View
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('customer.bookings.index') }}" class="btn btn-secondary btn-sm mt-4 w-full">All my bookings</a>
                </section>
            @endif

            <section class="card p-5">
                <h2 class="text-sm font-bold text-slate-900">Organiser</h2>
                <div class="mt-3 flex items-center gap-3">
                    <x-org-avatar :organisation="$event->organisation" size="md" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $event->organisation?->name ?? 'EventHub' }}</p>
                        @if ($event->organisation?->website)
                            <a href="{{ $event->organisation->website }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:text-brand-800">
                                <x-icon name="external" class="w-3 h-3" /> Website
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </aside>
    </div>
@endsection
