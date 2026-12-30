@extends('layouts.app')

@section('title', $event->title)

@php
    $prefix = $portal.'.events';
    [$badgeClass, $badgeLabel] = $event->status->badgeClasses();
    $isSuperAdmin = auth()->user()->isSuperAdmin();
    $weekdayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
@endphp

@section('topbar')
    <p class="text-sm text-muted">
        <span class="font-medium text-slate-700">{{ $isSuperAdmin ? 'All organisations' : ($event->organisation?->name ?? 'Events') }}</span>
        <span class="mx-1.5 text-slate-300">/</span>
        <a href="{{ route($prefix.'.index') }}" class="hover:text-slate-700">Events</a>
        <span class="mx-1.5 text-slate-300">/</span>
        {{ $event->title }}
    </p>
@endsection

@section('content')
    <x-page-header
        :eyebrow="$event->recurrence_type->label()"
        :title="$event->title"
        :subtitle="$event->summary ?? null"
    >
        <x-slot:actions>
            <a href="{{ route($prefix.'.edit', $event) }}" class="btn btn-secondary"><x-icon name="edit" /> Edit</a>

            <form method="POST" action="{{ route($prefix.'.status', $event) }}"
                data-confirm="{{ $event->status->value === 'published' ? 'Unpublish this event? Customers will no longer be able to see or book it.' : 'Publish this event? Customers will be able to see and book it.' }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn {{ $event->status->value === 'published' ? 'btn-secondary' : 'btn-primary' }}">
                    <x-icon :name="$event->status->value === 'published' ? 'eye-off' : 'eye'" />
                    {{ $event->status->value === 'published' ? 'Unpublish' : 'Publish' }}
                </button>
            </form>

            <form method="POST" action="{{ route($prefix.'.destroy', $event) }}"
                data-confirm="Delete {{ $event->title }}? Its schedule and bookings are removed too.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-soft" aria-label="Delete {{ $event->title }}">
                    <x-icon name="trash" class="w-4 h-4" />
                </button>
            </form>
        </x-slot:actions>
    </x-page-header>

    {{-- Summary strip --}}
    <div class="mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                <x-icon name="calendar" class="w-5 h-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-muted">Schedule</p>
                <p class="truncate text-sm font-bold text-slate-900">{{ $event->scheduleSummary() }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                <x-icon name="clock" class="w-5 h-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-muted">Dates</p>
                <p class="text-xl font-bold tabular-nums leading-tight text-slate-900">{{ $event->occurrences->count() }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <x-icon name="ticket" class="w-5 h-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-muted">Bookings</p>
                <p class="text-xl font-bold tabular-nums leading-tight text-slate-900">{{ $event->bookings_count }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <x-icon name="activity" class="w-5 h-5" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-muted">Status</p>
                <span class="badge {{ $badgeClass }} mt-0.5">{{ $badgeLabel }}</span>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            {{-- Details --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Details</h2>
                        <p class="mt-0.5 text-xs text-muted">What customers see on the event page</p>
                    </div>
                </div>
                <div class="card-body space-y-5">
                    @if ($event->description)
                        <div>
                            <p class="text-xs font-medium text-muted">Description</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $event->description }}</p>
                        </div>
                    @endif

                    <dl class="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="building" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Organisation</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">{{ $event->organisation?->name ?? '—' }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="globe" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Location</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">
                                    {{ collect([$event->venue, $event->city])->filter()->join(', ') ?: 'Not set' }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="ticket" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Price</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">
                                    {{ $event->price_cents > 0 ? $event->formatAmount($event->price_cents) : 'Free' }}
                                </dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                <x-icon name="users" class="w-4 h-4" />
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-muted">Capacity</dt>
                                <dd class="mt-0.5 truncate text-sm font-semibold text-slate-800">
                                    {{ $event->capacity ? $event->capacity.' places' : 'Unlimited' }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Schedule --}}
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Dates &amp; sessions</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ $event->occurrences->count() }} date(s) on the schedule</p>
                    </div>
                </div>

                <div class="border-b border-line px-5 py-4">
                    <form method="POST" action="{{ route($prefix.'.occurrences.store', $event) }}"
                        class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <div class="flex-1">
                            <label for="date" class="form-label">Add a date</label>
                            <input type="date" name="date" id="date" value="{{ old('date') }}" class="form-input" required>
                            @error('date') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:w-40">
                            <label for="capacity" class="form-label">Capacity</label>
                            <input type="number" name="capacity" id="capacity" min="1" class="form-input" placeholder="Unlimited">
                            @error('capacity') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-secondary"><x-icon name="plus" /> Add date</button>
                    </form>
                </div>

                @if ($event->occurrences->isEmpty())
                    <x-empty-state icon="calendar" title="No dates scheduled"
                        description="Add a date above, or edit the event to set up a repeating schedule." />
                @else
                    <div class="divide-y divide-line">
                        @foreach ($event->occurrences as $occurrence)
                            @php $remaining = $occurrence->remainingCapacity(); @endphp
                            <div class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                            <x-icon name="calendar" class="w-4 h-4" />
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-900">{{ $occurrence->label() }}</p>
                                            <p class="text-xs text-muted">
                                                {{ $occurrence->sessions->count() }} session(s)
                                                @if ($remaining !== null)
                                                    · {{ $remaining }} of {{ $occurrence->capacity }} places left
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span class="badge {{ $occurrence->status === 'scheduled' ? 'badge-active' : 'badge-neutral' }}">
                                            {{ ucfirst($occurrence->status) }}
                                        </span>
                                        <form method="POST" action="{{ route($prefix.'.occurrences.destroy', [$event, $occurrence]) }}"
                                            data-confirm="Remove {{ $occurrence->label() }} from the schedule?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm hover:!text-rose-600" aria-label="Remove {{ $occurrence->label() }}">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                @if ($occurrence->sessions->isNotEmpty())
                                    <ul class="mt-3 space-y-1.5 pl-12">
                                        @foreach ($occurrence->sessions as $session)
                                            <li class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3 py-2 text-sm">
                                                <span class="flex items-center gap-2 min-w-0">
                                                    <x-icon name="clock" class="w-3.5 h-3.5 flex-none text-slate-400" />
                                                    <span class="truncate font-medium text-slate-700">{{ $session->title }}</span>
                                                </span>
                                                <span class="flex-none text-xs text-muted">
                                                    {{ $session->timeRange() }}
                                                    @if ($session->price_cents > 0)
                                                        · {{ $event->formatAmount($session->price_cents) }}
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Bookings --}}
            <section class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Recent bookings</h2>
                        <p class="mt-0.5 text-xs text-muted">The last {{ $recentBookings->count() }} bookings</p>
                    </div>
                </div>

                @if ($recentBookings->isEmpty())
                    <x-empty-state icon="ticket" title="No bookings yet"
                        description="Once the event is published, customer bookings appear here." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[36rem] text-left text-sm">
                            <thead class="border-b border-line bg-canvas/70">
                                <tr>
                                    <th scope="col" class="table-head px-5 py-3 font-semibold">Customer</th>
                                    <th scope="col" class="table-head px-4 py-3 font-semibold">Selection</th>
                                    <th scope="col" class="table-head px-4 py-3 font-semibold">Amount</th>
                                    <th scope="col" class="table-head px-5 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($recentBookings as $booking)
                                    @php [$bookingBadge, $bookingLabel] = $booking->status->badgeClasses(); @endphp
                                    <tr class="transition hover:bg-canvas/60">
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <x-avatar :user="$booking->user" size="md" />
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-900">{{ $booking->user?->name ?? '—' }}</p>
                                                    <p class="truncate text-xs text-muted">{{ $booking->reference }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-[0.8125rem] text-slate-600">
                                            {{ $booking->description() }}
                                        </td>
                                        <td class="px-4 py-3.5 text-[0.8125rem] font-medium tabular-nums text-slate-700">
                                            {{ $booking->formattedAmount() }}
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="badge {{ $bookingBadge }}">{{ $bookingLabel }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6">
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Recurrence</h2>
                </div>
                <div class="card-body space-y-4">
                    <div>
                        <p class="text-xs font-medium text-muted">Repeats</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->recurrence_type->label() }}</p>
                    </div>

                    @if ($event->isRecurring())
                        <div>
                            <p class="text-xs font-medium text-muted">Every</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-800">
                                {{ $event->recurrence_interval }}
                                {{ match ($event->recurrence_type->value) {
                                    'weekly' => 'week(s)',
                                    'monthly' => 'month(s)',
                                    default => 'day(s)',
                                } }}
                            </p>
                        </div>

                        @if ($event->recurrence_days)
                            <div>
                                <p class="text-xs font-medium text-muted">On</p>
                                <p class="mt-0.5 text-sm font-semibold text-slate-800">
                                    {{ collect($event->recurrence_days)->map(fn ($day) => $weekdayNames[$day - 1] ?? '')->join(', ') }}
                                </p>
                            </div>
                        @endif

                        @if ($event->recurrence_end_date)
                            <div>
                                <p class="text-xs font-medium text-muted">Until</p>
                                <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->recurrence_end_date->format('j M Y') }}</p>
                            </div>
                        @endif

                        @if ($event->recurrence_count)
                            <div>
                                <p class="text-xs font-medium text-muted">Dates</p>
                                <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->recurrence_count }} in total</p>
                            </div>
                        @endif
                    @else
                        <div>
                            <p class="text-xs font-medium text-muted">First date</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->start_date?->format('j M Y') ?? '—' }}</p>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Booking window</h2>
                </div>
                <div class="card-body space-y-4">
                    <div>
                        <p class="text-xs font-medium text-muted">Opens</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->booking_opens_at?->format('j M Y, H:i') ?? 'As soon as published' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted">Closes</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->booking_closes_at?->format('j M Y, H:i') ?? 'Until the event starts' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted">Max per order</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $event->max_per_order }} ticket(s)</p>
                    </div>
                </div>
            </section>

            @if ($event->creator)
                <section class="card">
                    <div class="card-header">
                        <h2 class="card-title">Created by</h2>
                    </div>
                    <div class="card-body">
                        <div class="flex items-center gap-3">
                            <x-avatar :user="$event->creator" size="md" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $event->creator->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $event->created_at?->format('j M Y') }}</p>
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
