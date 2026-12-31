<?php

namespace App\Http\Controllers\Webhook;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\Payments\StripeGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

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
            'checkout.session.async_payment_succeeded' => $this->completeCheckout($event->data->object),
            'checkout.session.async_payment_failed' => $this->expireCheckout($event->data->object),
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

        if (! $booking || $booking->isConfirmed()) {
            return;
        }

        // Only a paid session may confirm a booking. A session that is still
        // open, or that failed, must leave the booking alone.
        if (! $this->sessionIsPaid($session)) {
            return;
        }

        // The session must belong to this booking, and the amount taken must
        // match what the customer agreed to pay.
        if (! $this->sessionMatchesBooking($session, $booking)) {
            report(new RuntimeException(
                'Stripe checkout session does not match booking '.$booking->reference.'.'
            ));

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

        if (! $booking || ! $booking->isPending()) {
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

    /**
     * Whether the money for the session has been taken.
     */
    private function sessionIsPaid(object $session): bool
    {
        $status = $session->payment_status ?? null;

        return $status === 'paid' || $status === 'no_payment_required';
    }

    /**
     * Whether the session belongs to the booking and charged the right amount.
     */
    private function sessionMatchesBooking(object $session, Booking $booking): bool
    {
        $sessionId = $session->id ?? null;

        if ($sessionId && $booking->stripe_checkout_session_id) {
            if ($sessionId !== $booking->stripe_checkout_session_id) {
                return false;
            }
        }

        $amount = $session->amount_total ?? null;

        if ($amount === null) {
            return true;
        }

        return (int) $amount === $booking->amount_cents;
    }
}
