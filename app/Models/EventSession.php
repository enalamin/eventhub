<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event_id', 'event_occurrence_id', 'title', 'description',
    'starts_at', 'ends_at', 'price_cents', 'capacity', 'sort_order',
])]
class EventSession extends Model
{
    /** @use HasFactory<EventSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime:H:i',
            'ends_at' => 'datetime:H:i',
            'price_cents' => 'integer',
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(EventOccurrence::class, 'event_occurrence_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * The number of places already taken in this session.
     */
    public function bookedQuantity(): int
    {
        $this->loadMissing('bookings');

        return (int) $this->bookings
            ->filter(fn (Booking $booking) => $booking->status->holdsCapacity())
            ->sum('quantity');
    }

    /**
     * The number of places still available.
     */
    public function remainingCapacity(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->bookedQuantity());
    }

    /**
     * Whether this session can still be booked.
     */
    public function isBookable(): bool
    {
        return $this->occurrence?->isBookable() ?? false;
    }

    /**
     * The time range, e.g. "09:00 – 10:30".
     */
    public function timeRange(): string
    {
        return $this->starts_at->format('H:i').' – '.$this->ends_at->format('H:i');
    }

    /**
     * The session price in whole currency units.
     */
    public function price(): float
    {
        return $this->price_cents / 100;
    }
}
