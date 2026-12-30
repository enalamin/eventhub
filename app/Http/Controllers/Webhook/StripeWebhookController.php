<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\Payments\StripeGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives Stripe webhooks.
 *
 * This route is public (Stripe cannot sign in) but every payload is verified
 * against the webhook signing secret before it is acted on.
 */
class StripeWebhookController extends Controller
{
    public function __construct(
        private readonly StripeGateway $stripe,
        private readonly BookingService $bookings,
    ) {}

    /**
     * Handle an incoming Stripe event.
     */
    public function handle(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        if (! $signature || ! $this->stripe->verifyWebhook($payload, $signature)) {
            return response()->json(['error' => 'Invalid signature.'], 400);
        }

        $event = $this->stripe->lastWebhookEvent();

        if (! $event) {
            return response()->json(['error' => 'Unable to read the event.'], 400);
        }

        match ($event->type) {
            'checkout.session.completed' => $this->completeCheckout($event->data->object),
            'checkout.session.expired' => $this->expireCheckout($event->data->object),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    /**
     * Confirm the booking behind a completed checkout.
     */
    private function completeCheckout(object $session): void
    {
        $booking = $this->bookingFor($session);

        if (! $booking || $booking->status->value === 'confirmed') {
            return;
        }

        $paymentIntent = $session->payment_intent ?? null;

        $this->bookings->confirm($booking, is_string($paymentIntent) ? $paymentIntent : null);
    }

    /**
     * Release the places held by an expired checkout.
     */
    private function expireCheckout(object $session): void
    {
        $booking = $this->bookingFor($session);

        if (! $booking || $booking->status->value !== 'pending') {
            return;
        }

        $booking->forceFill([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();
    }

    /**
     * Find the booking a checkout session belongs to.
     */
    private function bookingFor(object $session): ?Booking
    {
        $bookingId = $session->metadata->booking_id ?? null;

        if ($bookingId) {
            return Booking::query()->find((int) $bookingId);
        }

        $reference = $session->metadata->booking_reference ?? null;

        return $reference ? Booking::query()->where('reference', $reference)->first() : null;
    }
}
