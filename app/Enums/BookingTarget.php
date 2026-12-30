<?php

namespace App\Enums;

/**
 * What a booking covers.
 *
 * A customer may buy the whole event, a single date, or a single session
 * (time slot) within a date.
 */
enum BookingTarget: string
{
    case Event = 'event';
    case Occurrence = 'occurrence';
    case Session = 'session';

    public function label(): string
    {
        return match ($this) {
            self::Event => 'Whole event',
            self::Occurrence => 'Single date',
            self::Session => 'Session',
        };
    }

    /**
     * Work out the target from the columns that are set on a booking.
     */
    public static function fromBooking(?int $occurrenceId, ?int $sessionId): self
    {
        return match (true) {
            $sessionId !== null => self::Session,
            $occurrenceId !== null => self::Occurrence,
            default => self::Event,
        };
    }
}
