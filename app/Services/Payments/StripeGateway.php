<?php

namespace App\Services\Payments;

use App\Models\Booking;
use App\Services\BookingService;
use Stripe\Checkout\Session;
use Stripe\Event as StripeEvent;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\StripeClient;
use Stripe\Webhook;

/**
 * Takes payment through Stripe Checkout.
 */
class StripeGateway implements PaymentGateway
{
    /**
     * The event decoded from the last verified webhook.
     */
    private ?StripeEvent $lastWebhookEvent = null;

    public function __construct(
        private readonly StripeClient $client,
        private readonly BookingService $bookings,
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret_key'));
    }

    /**
     * Create (or reuse) a Stripe Checkout session for the booking.
     *
     * @throws PaymentFailedException when Stripe cannot be reached
     */
    public function checkoutUrl(Booking $booking, string $successUrl, string $cancelUrl): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        // Free bookings have nothing to charge, so they skip Stripe entirely.
        if ($booking->amount_cents <= 0) {
            return null;
        }

        $existing = $this->openSessionFor($booking);

        if ($existing?->url) {
            return $existing->url;
        }

        $event = $booking->event;

        try {
            $session = $this->client->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $booking->user->email,
                'client_reference_id' => (string) $booking->id,
                'metadata' => [
                    'booking_id' => (string) $booking->id,
                    'booking_reference' => $booking->reference,
                ],
                'line_items' => [
                    [
                        'quantity' => $booking->quantity,
                        'price_data' => [
                            'currency' => strtolower($booking->currency),
                            // The amount is taken from the booking rather than the
                            // event so a price change after booking cannot alter
                            // what the customer agreed to pay.
                            'unit_amount' => intdiv($booking->amount_cents, $booking->quantity),
                            'product_data' => [
                                'name' => $event?->title ?? 'Event ticket',
                                'description' => $this->bookings->describe($booking),
                            ],
                        ],
                    ],
                ],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ], [
                // A repeated request for the same booking must not create a
                // second charge, so the key is derived from the booking.
                'idempotency_key' => 'booking-'.$booking->reference,
            ]);
        } catch (ApiErrorException $exception) {
            report($exception);

            throw new PaymentFailedException(
                'The payment provider could not be reached. Please try again.',
                previous: $exception,
            );
        }

        $booking->forceFill(['stripe_checkout_session_id' => $session->id])->save();

        return $session->url;
    }

    /**
     * Confirm the booking after Stripe reports a completed checkout.
     */
    public function markPaid(Booking $booking, ?string $paymentIntentId = null): Booking
    {
        return $this->bookings->confirm($booking, $paymentIntentId);
    }

    /**
     * Confirm the booking when Stripe already holds the money.
     *
     * The webhook is the source of truth, but it can arrive after the customer
     * returns from the checkout. Looking the session up closes that gap.
     */
    public function confirmFromProvider(Booking $booking): Booking
    {
        $sessionId = $booking->stripe_checkout_session_id;

        if (! filled($sessionId)) {
            return $booking;
        }

        $session = $this->retrieveSession($sessionId);

        if (! $session || ! $this->sessionIsPaid($session)) {
            return $booking;
        }

        $paymentIntent = $session->payment_intent ?? null;

        return $this->bookings->confirm(
            $booking,
            is_string($paymentIntent) ? $paymentIntent : null,
        );
    }

    /**
     * Close the checkout session of a booking that was cancelled.
     */
    public function expire(Booking $booking): void
    {
        $sessionId = $booking->stripe_checkout_session_id;

        if (! filled($sessionId)) {
            return;
        }

        try {
            $this->client->checkout->sessions->expire($sessionId);
        } catch (ApiErrorException $exception) {
            // The session may already be closed, which is the desired outcome.
            report($exception);
        }
    }

    /**
     * Look up a checkout session by id.
     */
    public function retrieveSession(string $sessionId): ?Session
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            return $this->client->checkout->sessions->retrieve($sessionId);
        } catch (ApiErrorException $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Verify the signature of an incoming webhook payload.
     */
    public function verifyWebhook(string $payload, string $signature): bool
    {
        $secret = config('services.stripe.webhook_secret');

        if (! filled($secret)) {
            return false;
        }

        try {
            $this->lastWebhookEvent = Webhook::constructEvent(
                $payload,
                $signature,
                $secret,
            );
        } catch (SignatureVerificationException|UnexpectedValueException $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    /**
     * The decoded webhook event, if the last payload verified.
     */
    public function lastWebhookEvent(): ?StripeEvent
    {
        return $this->lastWebhookEvent;
    }

    /**
     * Whether a checkout session has been paid for.
     */
    public function sessionIsPaid(Session $session): bool
    {
        $status = $session->payment_status ?? null;

        return $status === 'paid' || $status === 'no_payment_required';
    }

    /**
     * The checkout session of a booking, when it is still open for payment.
     */
    private function openSessionFor(Booking $booking): ?Session
    {
        $sessionId = $booking->stripe_checkout_session_id;

        if (! filled($sessionId)) {
            return null;
        }

        $session = $this->retrieveSession($sessionId);

        if (! $session) {
            return null;
        }

        return ($session->status ?? null) === 'open' ? $session : null;
    }
}
