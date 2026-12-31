<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Services\BookingService;

/**
 * Used when no payment gateway is configured.
 *
 * The booking is confirmed straight away so the rest of the application can
 * be developed and tested without a live Stripe account.
 */
class NullGateway implements PaymentGateway
{
    public function __construct(private readonly BookingService $bookings) {}

    public function isConfigured(): bool
    {
        return false;
    }

    public function checkoutUrl(Booking $booking, string $successUrl, string $cancelUrl): ?string
    {
        return null;
    }

    public function markPaid(Booking $booking, ?string $paymentIntentId = null): Booking
    {
        return $this->bookings->confirm($booking, $paymentIntentId);
    }

    public function confirmFromProvider(Booking $booking): Booking
    {
        return $this->bookings->confirm($booking);
    }

    public function expire(Booking $booking): void
    {
        //
    }
}
