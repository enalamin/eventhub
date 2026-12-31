@php
    $next = $event->nextOccurrenceDate();
@endphp

<article class="card flex flex-col overflow-hidden transition hover:shadow-pop">
    <div class="relative h-28 bg-gradient-to-br from-brand-600 via-brand-500 to-accent-500">
        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
        <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-4">
            <span class="badge bg-white/90 text-brand-800">{{ $event->recurrence_type->label() }}</span>
            @if ($event->price_cents > 0)
                <span class="badge bg-white/90 text-slate-700">{{ $event->formatAmount($event->price_cents) }}</span>
            @else
                <span class="badge bg-white/90 text-emerald-700">Free</span>
            @endif
        </div>
    </div>

    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">
            {{ $event->organisation?->name ?? '' }}
        </p>
        <h2 class="mt-1.5 text-base font-bold leading-snug text-slate-900">
            <a href="{{ route('events.show', $event) }}" class="hover:text-brand-700">{{ $event->title }}</a>
        </h2>

        @if ($event->summary)
            <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $event->summary }}</p>
        @endif

        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex items-center gap-2 text-muted">
                <x-icon name="calendar" class="w-4 h-4 flex-none text-slate-400" />
                <dd class="truncate">{{ $next?->format('D j M Y') ?? 'Dates to be announced' }}</dd>
            </div>
            @if ($event->venue || $event->city)
                <div class="flex items-center gap-2 text-muted">
                    <x-icon name="globe" class="w-4 h-4 flex-none text-slate-400" />
                    <dd class="truncate">{{ collect([$event->venue, $event->city])->filter()->join(', ') }}</dd>
                </div>
            @endif
            <div class="flex items-center gap-2 text-muted">
                <x-icon name="clock" class="w-4 h-4 flex-none text-slate-400" />
                <dd class="truncate">
                    {{ $event->occurrences_count }} date(s) · {{ $event->sessions_count }} session(s)
                </dd>
            </div>
        </dl>

        <div class="mt-5 flex-1"></div>

        <a href="{{ route('events.show', $event) }}" class="btn btn-secondary w-full">
            View dates &amp; book
        </a>
    </div>
</article>
