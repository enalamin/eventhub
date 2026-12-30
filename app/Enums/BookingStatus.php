<?php

namespace App\Enums;

/**
 * The payment state of a booking.
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting payment',
            self::Confirmed => 'Confirmed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    /**
     * Whether the booking still holds a place.
     */
    public function holdsCapacity(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed], true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function badgeClasses(): array
    {
        return match ($this) {
            self::Pending => ['badge-amber', 'Awaiting payment'],
            self::Confirmed => ['badge-active', 'Confirmed'],
            self::Cancelled => ['badge-neutral', 'Cancelled'],
            self::Refunded => ['badge-suspended', 'Refunded'],
        };
    }
}
