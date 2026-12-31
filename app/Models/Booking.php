<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingTarget;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'user_id', 'event_id', 'event_occurrence_id', 'event_session_id',
    'quantity', 'amount_cents', 'currency', 'status', 'reference',
    'stripe_checkout_session_id', 'stripe_payment_intent_id', 'booked_at', 'cancelled_at',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'quantity' => 'integer',
            'amount_cents' => 'integer',
            'booked_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $booking->reference ??= static::generateReference();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(EventOccurrence::class, 'event_occurrence_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(EventSession::class, 'event_session_id');
    }

    /**
     * What this booking covers.
     */
    public function target(): BookingTarget
    {
        return BookingTarget::fromBooking($this->event_occurrence_id, $this->event_session_id);
    }

    /**
     * Bookings that still hold a place.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeHolding(Builder $query): void
    {
        $query->whereIn('status', [
            BookingStatus::Pending->value,
            BookingStatus::Confirmed->value,
        ]);
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed->value);
    }

    /**
     * Whether the booking is still waiting for payment.
     */
    public function isPending(): bool
    {
        return $this->status === BookingStatus::Pending;
    }

    /**
     * Whether the booking has been paid for.
     */
    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    /**
     * A human readable description of what was booked.
     */
    public function description(): string
    {
        $event = $this->event;

        return match ($this->target()) {
            BookingTarget::Event => $event?->title ?? 'Event',
            BookingTarget::Occurrence => ($event?->title ?? 'Event').' — '.$this->occurrence?->label(),
            BookingTarget::Session => ($event?->title ?? 'Event').' — '.$this->session?->title.' ('.$this->occurrence?->label().')',
        };
    }

    /**
     * The total in whole currency units.
     */
    public function amount(): float
    {
        return $this->amount_cents / 100;
    }

    /**
     * Format the total, e.g. "GBP 24.00".
     */
    public function formattedAmount(): string
    {
        return $this->currency.' '.number_format($this->amount_cents / 100, 2);
    }

    /**
     * Generate a short, human readable booking reference.
     */
    public static function generateReference(): string
    {
        do {
            $reference = strtoupper(Str::random(3)).'-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
