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
     * The URL the customer must visit to pay for the booking.
     *
     * Returns null when there is nothing to pay: either the gateway is not
     * configured, or the booking has already been paid for.
     *
     * @throws PaymentFailedException when the provider could not be reached
     */
    public function checkoutUrl(Booking $booking, string $successUrl, string $cancelUrl): ?string;

    /**
     * Mark the booking as paid.
     */
    public function markPaid(Booking $booking, ?string $paymentIntentId = null): Booking;

    /**
     * Confirm the booking when the provider already holds the money.
     *
     * This covers the window between the customer paying and the webhook
     * arriving, so a customer who returns from the checkout sees a confirmed
     * ticket straight away.
     */
    public function confirmFromProvider(Booking $booking): Booking;

    /**
     * Close the payment session of a booking that is no longer wanted.
     *
     * Without this the customer could still pay for a cancelled booking.
     */
    public function expire(Booking $booking): void;
}
