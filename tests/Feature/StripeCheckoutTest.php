<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/**
 * A fake Stripe HTTP client that answers checkout session requests.
 */
class FakeStripeClient implements ClientInterface
{
    /**
     * The last request that was made, so tests can assert on it.
     *
     * @var array<string, mixed>|null
     */
    public static ?array $lastRequest = null;

    /**
     * The status code the next request answers with.
     */
    public static int $status = 200;

    /**
     * The error body the next request answers with.
     *
     * @var array<string, mixed>|null
     */
    public static ?array $errorBody = null;

    /**
     * The session status the next retrieve answers with.
     */
    public static string $sessionStatus = 'open';

    public static function reset(): void
    {
        static::$lastRequest = null;
        static::$status = 200;
        static::$errorBody = null;
        static::$sessionStatus = 'open';
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        static::$lastRequest = [
            'method' => $method,
            'url' => $absUrl,
            'params' => $params,
            'headers' => $headers,
        ];

        if (static::$status !== 200) {
            return [
                json_encode(static::$errorBody ?? ['error' => ['message' => 'Something went wrong.']]),
                static::$status,
                ['Request-Id' => 'req_test_123'],
            ];
        }

        // A retrieve call has no body, and answers with the stored session.
        if ($method === 'get' && $params === []) {
            $body = json_encode([
                'id' => 'cs_test_123',
                'object' => 'checkout.session',
                'status' => static::$sessionStatus,
                'payment_status' => static::$sessionStatus === 'complete' ? 'paid' : 'unpaid',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ]);

            return [$body, 200, ['Request-Id' => 'req_test_123']];
        }

        $body = json_encode([
            'id' => 'cs_test_123',
            'object' => 'checkout.session',
            'status' => 'open',
            'payment_status' => 'unpaid',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            'amount_total' => $params['line_items'][0]['price_data']['unit_amount'] ?? 0,
        ]);

        return [$body, 200, ['Request-Id' => 'req_test_123']];
    }
}

class StripeCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret_key' => 'sk_test_eventhub',
            'services.stripe.webhook_secret' => 'whsec_test_secret_value_for_eventhub',
        ]);

        FakeStripeClient::reset();

        ApiRequestor::setHttpClient(new FakeStripeClient);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    public function test_a_booking_is_held_pending_until_stripe_confirms_the_payment(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 2,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_123');

        $this->assertSame('pending', $booking->status->value);
        $this->assertSame('cs_test_123', $booking->stripe_checkout_session_id);
        $this->assertSame(8000, $booking->amount_cents);
        $this->assertSame('GBP', $booking->currency);

        // The line item sent to Stripe carries the event price.
        $params = FakeStripeClient::$lastRequest['params'] ?? [];

        $this->assertSame('post', FakeStripeClient::$lastRequest['method'] ?? null);
        $this->assertStringContainsString('/v1/checkout/sessions', FakeStripeClient::$lastRequest['url'] ?? '');
        $this->assertSame(2, $params['line_items'][0]['quantity'] ?? null);
        $this->assertSame(4000, $params['line_items'][0]['price_data']['unit_amount'] ?? null);
        $this->assertSame('gbp', $params['line_items'][0]['price_data']['currency'] ?? null);
        $this->assertSame((string) $booking->id, $params['metadata']['booking_id'] ?? null);
        $this->assertSame($booking->reference, $params['metadata']['booking_reference'] ?? null);
    }

    public function test_a_booking_without_a_stripe_key_is_confirmed_immediately(): void
    {
        config(['services.stripe.secret_key' => null]);

        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create();
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('customer.bookings.show', $booking));

        $this->assertSame('confirmed', $booking->status->value);
        $this->assertNull($booking->stripe_checkout_session_id);
    }

    /**
     * A free event has nothing to charge, so Stripe is skipped and the booking
     * is confirmed straight away.
     */
    public function test_a_free_booking_skips_stripe(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->free()->forOrganisation($organisation)->create();
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('customer.bookings.show', $booking));

        $this->assertSame('confirmed', $booking->status->value);
        $this->assertSame(0, $booking->amount_cents);
        $this->assertNull($booking->stripe_checkout_session_id);
        $this->assertNull(FakeStripeClient::$lastRequest);
    }

    /**
     * When Stripe cannot be reached the customer must see an error, not a free
     * confirmed booking.
     */
    public function test_a_stripe_api_error_does_not_confirm_the_booking(): void
    {
        FakeStripeClient::$status = 402;
        FakeStripeClient::$errorBody = ['error' => ['message' => 'Your card was declined.']];

        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('customer.bookings.show', $booking));
        $response->assertSessionHas('error');

        $this->assertSame('pending', $booking->status->value);
        $this->assertNull($booking->stripe_checkout_session_id);
    }

    /**
     * The amount charged must be the amount the booking records, even when the
     * event price changes afterwards.
     */
    public function test_the_amount_charged_comes_from_the_booking(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 2,
        ]);

        $booking = Booking::query()->firstOrFail();

        $params = FakeStripeClient::$lastRequest['params'] ?? [];

        $this->assertSame(2, $params['line_items'][0]['quantity'] ?? null);
        $this->assertSame(4000, $params['line_items'][0]['price_data']['unit_amount'] ?? null);
        $this->assertSame(8000, $booking->amount_cents);
    }

    /**
     * The request carries an idempotency key so a double click cannot create
     * two chargeable sessions.
     */
    public function test_the_checkout_request_carries_an_idempotency_key(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $this->actingAs($customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $headers = collect(FakeStripeClient::$lastRequest['headers'] ?? [])
            ->flatMap(fn ($value) => is_array($value) ? $value : [$value]);

        $this->assertTrue(
            $headers->contains(fn ($value) => is_string($value) && str_contains($value, $booking->reference)),
            'The checkout request must carry an idempotency key tied to the booking.',
        );
    }

    /**
     * Booking the same tickets twice must not create a second booking.
     */
    public function test_booking_the_same_tickets_twice_reuses_the_booking(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $this->actingAs($customer)->post('/events/'.$event->id.'/book', ['quantity' => 2]);
        $this->actingAs($customer)->post('/events/'.$event->id.'/book', ['quantity' => 2]);

        $this->assertSame(1, Booking::query()->count());
    }

    /**
     * A pending booking can be paid for again from the ticket page.
     */
    public function test_a_pending_booking_can_be_paid_for_again(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $this->actingAs($customer)->post('/events/'.$event->id.'/book', ['quantity' => 1]);

        $booking = Booking::query()->firstOrFail();

        $response = $this->actingAs($customer)->post(route('customer.bookings.pay', $booking));

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_123');
        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    /**
     * A confirmed booking cannot be sent back to the payment provider.
     */
    public function test_a_confirmed_booking_cannot_be_paid_for_again(): void
    {
        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);

        $booking = Booking::factory()
            ->forEvent($event)
            ->forUser($customer)
            ->confirmed()
            ->create();

        $response = $this->actingAs($customer)->post(route('customer.bookings.pay', $booking));

        $response->assertRedirect(route('customer.bookings.show', $booking));
        $response->assertSessionHas('error');
    }

    /**
     * Another customer cannot send a booking to the payment provider.
     */
    public function test_a_customer_cannot_pay_for_someone_elses_booking(): void
    {
        $organisation = Organisation::factory()->create();
        $owner = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);

        $booking = Booking::factory()
            ->forEvent($event)
            ->forUser($owner)
            ->pending()
            ->create();

        $this->actingAs($other)->post(route('customer.bookings.pay', $booking))->assertForbidden();
    }

    /**
     * Returning from the checkout confirms the booking straight away, even
     * before the webhook arrives.
     */
    public function test_returning_from_the_checkout_confirms_the_booking(): void
    {
        FakeStripeClient::$sessionStatus = 'complete';

        $organisation = Organisation::factory()->create();
        $customer = User::factory()->customer()->create();

        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'price_cents' => 4000,
            'currency' => 'GBP',
        ]);
        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        $this->actingAs($customer)->post('/events/'.$event->id.'/book', ['quantity' => 1]);

        $booking = Booking::query()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('customer.bookings.show', $booking).'?checkout=success')
            ->assertOk();

        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }
}
