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
     * Create a Stripe Checkout session for the booking.
     */
    public function createCheckoutSession(Booking $booking, string $successUrl, string $cancelUrl): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $event = $booking->event;

        // Stripe multiplies the unit amount by the quantity, so the price of a
        // single ticket is what belongs in the line item.
        $unitAmount = $this->bookings->unitPriceFor(
            $event,
            $booking->occurrence,
            $booking->session,
        );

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
                            'unit_amount' => $unitAmount,
                            'product_data' => [
                                'name' => $event?->title ?? 'Event ticket',
                                'description' => $this->bookings->describe($booking),
                            ],
                        ],
                    ],
                ],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);
        } catch (ApiErrorException $exception) {
            report($exception);

            return null;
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
}
