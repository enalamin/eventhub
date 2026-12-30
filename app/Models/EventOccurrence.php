<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Fillable(['event_id', 'date', 'status', 'source', 'capacity', 'notes'])]
class EventOccurrence extends Model
{
    /** @use HasFactory<EventOccurrenceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'capacity' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Dates that have not passed yet.
     *
     * @param  Builder<EventOccurrence>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereDate('date', '>=', today());
    }

    /**
     * Dates that are still open for booking.
     *
     * @param  Builder<EventOccurrence>  $query
     */
    public function scopeBookable(Builder $query): void
    {
        $query->upcoming()->where('status', 'scheduled');
    }

    /**
     * Whether this date can still be booked.
     */
    public function isBookable(): bool
    {
        return $this->status === 'scheduled' && $this->date->gte(today());
    }

    /**
     * The number of places already taken across every session.
     */
    public function bookedQuantity(): int
    {
        $this->loadMissing('bookings');

        return (int) $this->bookings
            ->filter(fn (Booking $booking) => $booking->status->holdsCapacity())
            ->sum('quantity');
    }

    /**
     * The number of places still available on this date.
     */
    public function remainingCapacity(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->bookedQuantity());
    }

    /**
     * The sessions of this date in display order.
     *
     * @return Collection<int, EventSession>
     */
    public function orderedSessions()
    {
        return $this->sessions()->orderBy('sort_order')->orderBy('starts_at')->get();
    }

    /**
     * A short label such as "Mon 3 Mar 2025".
     */
    public function label(): string
    {
        return $this->date->format('D j M Y');
    }

    /**
     * The date as a timestamp for sorting.
     */
    public function dateValue(): Carbon
    {
        return $this->date;
    }
}
