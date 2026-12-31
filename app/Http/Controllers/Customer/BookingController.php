<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\EventSession;
use App\Services\BookingService;
use App\Services\Payments\PaymentFailedException;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Booking a place at an event.
 */
class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly PaymentGateway $payments,
    ) {}

    /**
     * The customer's bookings.
     */
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with(['event.organisation:id,name,slug', 'occurrence:id,date', 'session:id,title,starts_at,ends_at'])
            ->latest()
            ->paginate(10);

        return view('customer.bookings.index', [
            'bookings' => $bookings,
        ]);
    }

    /**
     * A single booking.
     */
    public function show(Request $request, Booking $booking): View
    {
        $this->authorizeBooking($request, $booking);

        $booking->load(['event.organisation:id,name,slug', 'occurrence:id,date', 'session:id,title,starts_at,ends_at']);

        // The customer has just come back from the payment provider. Stripe
        // may not have delivered the webhook yet, so the provider is asked
        // directly whether the money has been taken.
        if ($request->query('checkout') === 'success' && $booking->isPending()) {
            $booking = $this->payments->confirmFromProvider($booking);
        }

        return view('customer.bookings.show', [
            'booking' => $booking,
        ]);
    }

    /**
     * Book a place and send the customer to payment.
     */
    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'selection' => ['nullable', 'string'],
            'occurrence_id' => ['nullable', 'integer'],
            'session_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'quantity.min' => 'Please book at least one ticket.',
        ]);

        [$occurrence, $session] = $this->resolveSelection($request, $event);

        $booking = $this->bookings->create(
            $request->user(),
            $event,
            $occurrence,
            $session,
            (int) ($data['quantity'] ?? 1),
        );

        try {
            $checkoutUrl = $this->payments->checkoutUrl(
                $booking,
                route('customer.bookings.show', $booking).'?checkout=success',
                route('events.show', $event).'?checkout=cancelled',
            );
        } catch (PaymentFailedException $exception) {
            return redirect()
                ->route('customer.bookings.show', $booking)
                ->with('error', $exception->getMessage());
        }

        if ($checkoutUrl) {
            return redirect()->away($checkoutUrl);
        }

        // There is nothing to pay for: the event is free, or no payment
        // gateway is configured, so the booking is confirmed here.
        $this->payments->markPaid($booking);

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('status', 'Your booking is confirmed. Reference '.$booking->reference.'.');
    }

    /**
     * Send the customer back to payment for a booking that was not completed.
     */
    public function pay(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        if (! $booking->isPending()) {
            return redirect()
                ->route('customer.bookings.show', $booking)
                ->with('error', 'This booking is not waiting for payment.');
        }

        try {
            $checkoutUrl = $this->payments->checkoutUrl(
                $booking,
                route('customer.bookings.show', $booking).'?checkout=success',
                route('customer.bookings.show', $booking).'?checkout=cancelled',
            );
        } catch (PaymentFailedException $exception) {
            return redirect()
                ->route('customer.bookings.show', $booking)
                ->with('error', $exception->getMessage());
        }

        if ($checkoutUrl) {
            return redirect()->away($checkoutUrl);
        }

        $this->payments->markPaid($booking);

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('status', 'Your booking is confirmed. Reference '.$booking->reference.'.');
    }

    /**
     * Cancel a booking.
     */
    public function destroy(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBooking($request, $booking);

        if ($booking->isConfirmed()) {
            return back()->with('error', 'This booking has already been paid for. Please contact the organiser to cancel it.');
        }

        // The checkout session is closed so the customer cannot pay for a
        // booking that no longer exists.
        $this->payments->expire($booking);

        $this->bookings->cancel($booking);

        return redirect()
            ->route('customer.bookings.index')
            ->with('status', 'Booking '.$booking->reference.' has been cancelled.');
    }

    /**
     * Work out which date and session the customer picked.
     *
     * The selection field holds "<occurrence id>:<session id>", where either
     * part may be empty for the whole event or a single date.
     *
     * @return array{0: EventOccurrence|null, 1: EventSession|null}
     */
    private function resolveSelection(Request $request, Event $event): array
    {
        $occurrenceId = null;
        $sessionId = null;

        if ($request->filled('selection')) {
            [$occurrenceId, $sessionId] = array_pad(
                explode(':', (string) $request->string('selection'), 2),
                2,
                null,
            );
        } else {
            $occurrenceId = $request->input('occurrence_id');
            $sessionId = $request->input('session_id');
        }

        $occurrence = null;
        $session = null;

        if (filled($sessionId)) {
            $session = EventSession::query()->find((int) $sessionId);
            $occurrence = $session?->occurrence;
        } elseif (filled($occurrenceId)) {
            $occurrence = EventOccurrence::query()->find((int) $occurrenceId);
        }

        // A selection that belongs to another event is ignored.
        if ($occurrence && $occurrence->event_id !== $event->id) {
            $occurrence = null;
            $session = null;
        }

        if ($session && $session->event_id !== $event->id) {
            $session = null;
        }

        return [$occurrence, $session];
    }

    /**
     * Make sure the signed in customer owns the booking.
     */
    private function authorizeBooking(Request $request, Booking $booking): void
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
    }
}
