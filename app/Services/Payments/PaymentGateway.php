<?php

namespace App\Services\Payments;

use App\Models\Booking;

/**
 * A payment gateway turns a pending booking into a paid booking.
 */
interface PaymentGateway
{
    /**
     * Whether the gateway is ready to take payments.
     */
    public function isConfigured(): bool;

    /**
     * Create a checkout session and return the URL the customer must visit.
     */
    public function createCheckoutSession(Booking $booking, string $successUrl, string $cancelUrl): ?string;

    /**
     * Mark the booking as paid.
     */
    public function markPaid(Booking $booking, ?string $paymentIntentId = null): Booking;
}
