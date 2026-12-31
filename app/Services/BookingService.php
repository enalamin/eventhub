<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingTarget;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\EventSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates bookings and enforces capacity limits.
 */
class BookingService
{
    /**
     * The price in cents of a single ticket for the given target.
     */
    public function unitPriceFor(Event $event, ?EventOccurrence $occurrence, ?EventSession $session): int
    {
        if ($session) {
            return $session->price_cents ?: $event->price_cents;
        }

        return $event->price_cents;
    }

    /**
     * The number of places left for a target, or null when unlimited.
     */
    public function remainingFor(Event $event, ?EventOccurrence $occurrence, ?EventSession $session): ?int
    {
        if ($session) {
            return $session->remainingCapacity();
        }

        if ($occurrence) {
            $remaining = $occurrence->remainingCapacity();

            if ($remaining !== null) {
                return $remaining;
            }
        }

        if ($event->capacity !== null) {
            $booked = (int) $event->bookings()
                ->holding()
                ->where(function ($query) use ($occurrence, $session) {
                    if ($session) {
                        $query->where('event_session_id', $session->id);
                    } elseif ($occurrence) {
                        $query->where('event_occurrence_id', $occurrence->id);
                    } else {
                        $query->whereNull('event_occurrence_id')->whereNull('event_session_id');
                    }
                })
                ->sum('quantity');

            return max(0, $event->capacity - $booked);
        }

        return null;
    }

    /**
     * Create a pending booking for a customer.
     *
     * @throws ValidationException when the request is not allowed
     */
    public function create(
        User $customer,
        Event $event,
        ?EventOccurrence $occurrence = null,
        ?EventSession $session = null,
        int $quantity = 1,
    ): Booking {
        if (! $event->isBookable()) {
            throw ValidationException::withMessages([
                'event' => 'This event is not open for bookings.',
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Please book at least one ticket.',
            ]);
        }

        if ($quantity > $event->max_per_order) {
            throw ValidationException::withMessages([
                'quantity' => 'You can book up to '.$event->max_per_order.' tickets per order.',
            ]);
        }

        if ($session && (! $occurrence || $session->event_occurrence_id !== $occurrence->id)) {
            throw ValidationException::withMessages([
                'session' => 'That session does not belong to the selected date.',
            ]);
        }

        if ($session && ! $session->isBookable()) {
            throw ValidationException::withMessages([
                'session' => 'That session is no longer available.',
            ]);
        }

        if ($occurrence && ! $occurrence->isBookable()) {
            throw ValidationException::withMessages([
                'occurrence' => 'That date is no longer available.',
            ]);
        }

        $remaining = $this->remainingFor($event, $occurrence, $session);

        if ($remaining !== null && $quantity > $remaining) {
            throw ValidationException::withMessages([
                'quantity' => $remaining === 0
                    ? 'There are no places left for that selection.'
                    : 'Only '.$remaining.' place'.($remaining === 1 ? '' : 's').' left for that selection.',
            ]);
        }

        $unitPrice = $this->unitPriceFor($event, $occurrence, $session);

        // A customer who clicks "Book" twice must not end up with two bookings
        // and two charges, so an identical pending booking is reused.
        $existing = $this->pendingBookingFor($customer, $event, $occurrence, $session, $quantity);

        if ($existing) {
            return $existing;
        }

        return DB::transaction(fn () => Booking::query()->create([
            'user_id' => $customer->id,
            'event_id' => $event->id,
            'event_occurrence_id' => $occurrence?->id,
            'event_session_id' => $session?->id,
            'quantity' => $quantity,
            'amount_cents' => $unitPrice * $quantity,
            'currency' => $event->currency,
            'status' => BookingStatus::Pending,
        ]));
    }

    /**
     * An identical booking the customer already has waiting for payment.
     */
    private function pendingBookingFor(
        User $customer,
        Event $event,
        ?EventOccurrence $occurrence,
        ?EventSession $session,
        int $quantity,
    ): ?Booking {
        return $customer->bookings()
            ->where('event_id', $event->id)
            ->where('event_occurrence_id', $occurrence?->id)
            ->where('event_session_id', $session?->id)
            ->where('quantity', $quantity)
            ->where('status', BookingStatus::Pending->value)
            ->latest()
            ->first();
    }

    /**
     * Confirm a booking once payment has been taken.
     */
    public function confirm(Booking $booking, ?string $paymentIntentId = null): Booking
    {
        $booking->forceFill([
            'status' => BookingStatus::Confirmed,
            'booked_at' => now(),
            'stripe_payment_intent_id' => $paymentIntentId ?? $booking->stripe_payment_intent_id,
        ])->save();

        return $booking;
    }

    /**
     * Cancel a booking and release its places.
     */
    public function cancel(Booking $booking): Booking
    {
        $booking->forceFill([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        return $booking;
    }

    /**
     * A short description of what a booking covers.
     */
    public function describe(Booking $booking): string
    {
        return match ($booking->target()) {
            BookingTarget::Event => 'Whole event',
            BookingTarget::Occurrence => $booking->occurrence?->label() ?? 'Single date',
            BookingTarget::Session => $booking->session?->title ?? 'Session',
        };
    }
}
