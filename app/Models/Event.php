<?php

namespace App\Models;

use App\Enums\BookingTarget;
use App\Enums\EventStatus;
use App\Enums\RecurrenceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'organisation_id', 'created_by', 'title', 'slug', 'summary', 'description',
    'venue', 'address', 'city', 'timezone', 'session_template', 'status', 'recurrence_type',
    'recurrence_interval', 'recurrence_days', 'recurrence_end_date', 'recurrence_count',
    'start_date', 'end_date', 'capacity', 'price_cents', 'currency',
    'booking_opens_at', 'booking_closes_at', 'max_per_order', 'published_at',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'recurrence_type' => RecurrenceType::class,
            'recurrence_days' => 'array',
            'session_template' => 'array',
            'recurrence_end_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'booking_opens_at' => 'datetime',
            'booking_closes_at' => 'datetime',
            'published_at' => 'datetime',
            'price_cents' => 'integer',
            'capacity' => 'integer',
            'max_per_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (blank($event->slug)) {
                $event->slug = static::uniqueSlugFor($event->title, $event->organisation_id);
            }
        });
    }

    /* ---------------------------------------------------------------------
     | Relations
     | ------------------------------------------------------------------ */

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(EventOccurrence::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /* ---------------------------------------------------------------------
     | Scopes
     | ------------------------------------------------------------------ */

    /**
     * Events customers are allowed to see: published, from any organisation.
     *
     * @param  Builder<Event>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', EventStatus::Published->value);
    }

    /**
     * Events of one organisation.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeForOrganisation(Builder $query, int $organisationId): void
    {
        $query->where('organisation_id', $organisationId);
    }

    /**
     * Events that have at least one date in the future.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereHas('occurrences', fn (Builder $q) => $q->whereDate('date', '>=', today()));
    }

    /**
     * @param  Builder<Event>  $query
     */
    public function scopeWithFutureOccurrences(Builder $query): void
    {
        $query->whereHas('occurrences', fn (Builder $q) => $q->whereDate('date', '>=', today()));
    }

    /**
     * Add the date and session counts shown on a catalogue card.
     *
     * Both counts only cover the dates that are still to come, so a card never
     * advertises a session that has already happened.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeWithUpcomingCounts(Builder $query): void
    {
        $upcoming = fn (Builder $q) => $q->whereDate('date', '>=', today());

        $query->withCount([
            'occurrences' => $upcoming,
            'sessions' => fn (Builder $q) => $q->whereHas('occurrence', $upcoming),
        ]);
    }

    /**
     * Order events by the date they next happen, soonest first.
     *
     * The start date of a recurring event is in the past once its first date
     * has passed, so the next occurrence is what decides the order.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeOrderedByNextDate(Builder $query): void
    {
        $query->withMin(
            ['occurrences' => fn (Builder $q) => $q->whereDate('date', '>=', today())],
            'date',
        )->orderBy('occurrences_min_date')->orderBy('start_date');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------ */

    /**
     * The first date of the event, taken from its earliest occurrence.
     */
    public function nextOccurrenceDate(): ?Carbon
    {
        $this->loadMissing('occurrences');

        return $this->occurrences
            ->filter(fn (EventOccurrence $occurrence) => $occurrence->date->isFuture() || $occurrence->date->isToday())
            ->sortBy('date')
            ->first()?->date;
    }

    /**
     * The last date of the event, taken from its latest occurrence.
     */
    public function lastOccurrenceDate(): ?Carbon
    {
        $this->loadMissing('occurrences');

        return $this->occurrences->sortByDesc('date')->first()?->date;
    }

    /**
     * Whether the event repeats over more than one date.
     */
    public function isRecurring(): bool
    {
        return $this->recurrence_type->isRecurring();
    }

    /**
     * Whether customers may buy tickets right now.
     */
    public function isBookable(): bool
    {
        if (! $this->status->isVisibleToCustomers()) {
            return false;
        }

        $now = now();

        if ($this->booking_opens_at && $now->lt($this->booking_opens_at)) {
            return false;
        }

        if ($this->booking_closes_at && $now->gt($this->booking_closes_at)) {
            return false;
        }

        return $this->nextOccurrenceDate() !== null;
    }

    /**
     * The session template stored on the event, always as a list of rows.
     *
     * Each row holds a title, a description, a start and end time, a price in
     * cents and an optional capacity.
     *
     * @return list<array<string, mixed>>
     */
    public function sessionTemplate(): array
    {
        return collect($this->session_template ?? [])
            ->map(fn (array $row) => [
                'title' => (string) ($row['title'] ?? ''),
                'description' => $row['description'] ?? null,
                'starts_at' => $row['starts_at'] ?? '09:00',
                'ends_at' => $row['ends_at'] ?? '10:00',
                'price_cents' => (int) ($row['price_cents'] ?? 0),
                'capacity' => isset($row['capacity']) && $row['capacity'] !== ''
                    ? (int) $row['capacity']
                    : null,
            ])
            ->filter(fn (array $row) => $row['title'] !== '')
            ->values()
            ->all();
    }

    /**
     * The total number of sessions across the whole schedule.
     */
    public function sessionCount(): int
    {
        return $this->sessions()->count();
    }

    /**
     * The price of a single ticket in whole currency units.
     */
    public function price(): float
    {
        return $this->price_cents / 100;
    }

    /**
     * A short, human readable summary of the schedule.
     */
    public function scheduleSummary(): string
    {
        $first = $this->nextOccurrenceDate();

        if (! $first) {
            return 'No dates scheduled';
        }

        if (! $this->isRecurring()) {
            return $first->format('D j M Y');
        }

        $last = $this->lastOccurrenceDate();

        return $last && $last->ne($first)
            ? $first->format('D j M Y').' – '.$last->format('D j M Y')
            : $first->format('D j M Y').' (recurring)';
    }

    /**
     * Build a collision free slug scoped to the organisation.
     */
    public static function uniqueSlugFor(string $title, int $organisationId): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('organisation_id', $organisationId)
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Format an amount in cents using the event currency.
     */
    public function formatAmount(int $cents): string
    {
        return $this->currency.' '.number_format($cents / 100, 2);
    }

    /**
     * A compact description of what is booked.
     */
    public function bookingTargetLabel(?BookingTarget $target = null): string
    {
        return match ($target ?? BookingTarget::Event) {
            BookingTarget::Event => 'Whole event',
            BookingTarget::Occurrence => 'Single date',
            BookingTarget::Session => 'Session',
        };
    }

    /**
     * The organiser facing status badge classes.
     *
     * @return array{0: string, 1: string}
     */
    protected function statusBadge(): Attribute
    {
        return Attribute::get(fn () => $this->status->badgeClasses());
    }
}
