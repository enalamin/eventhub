<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Stripe\WebhookSignature;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_secret_value_for_eventhub';

    private Organisation $organisation;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret_key' => 'sk_test_eventhub',
            'services.stripe.webhook_secret' => self::SECRET,
        ]);

        $this->organisation = Organisation::factory()->create();
        $this->customer = User::factory()->customer()->create();
    }

    /**
     * Build a Stripe event payload and its signature header.
     *
     * @param  array<string, mixed>  $data
     */
    private function signedPayload(array $data): array
    {
        $payload = json_encode([
            'id' => 'evt_test_'.uniqid(),
            'object' => 'event',
            'api_version' => '2024-06-20',
            'type' => $data['type'],
            'created' => time(),
            'data' => [
                'object' => $data['object'],
            ],
        ]);

        return [
            $payload,
            WebhookSignature::generateSignatureHeader($payload, self::SECRET),
        ];
    }

    private function booking(): Booking
    {
        $event = Event::factory()->published()->forOrganisation($this->organisation)->create();
        $event->occurrences()->create([
            'date' => today()->addDays(14),
            'status' => 'scheduled',
        ]);

        return Booking::factory()
            ->forEvent($event)
            ->forUser($this->customer)
            ->pending()
            ->create();
    }

    public function test_a_payload_without_a_signature_is_rejected(): void
    {
        $this->postJson('/webhooks/stripe', ['type' => 'checkout.session.completed'])
            ->assertStatus(400)
            ->assertJson(['error' => 'Invalid signature.']);
    }

    public function test_a_payload_with_a_wrong_signature_is_rejected(): void
    {
        [$payload] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => ['metadata' => ['booking_id' => 1]],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't=123,v1=deadbeef'],
            $payload,
        )->assertStatus(400);
    }

    public function test_a_completed_checkout_confirms_the_booking(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => [
                'id' => 'cs_test_123',
                'payment_intent' => 'pi_test_123',
                'payment_status' => 'paid',
                'amount_total' => $booking->amount_cents,
                'metadata' => [
                    'booking_id' => (string) $booking->id,
                    'booking_reference' => $booking->reference,
                ],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200)->assertJson(['received' => true]);

        $booking->refresh();

        $this->assertSame('confirmed', $booking->status->value);
        $this->assertNotNull($booking->booked_at);
        $this->assertSame('pi_test_123', $booking->stripe_payment_intent_id);
    }

    public function test_a_completed_checkout_finds_the_booking_by_reference(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => [
                'id' => 'cs_test_124',
                'payment_status' => 'paid',
                'amount_total' => $booking->amount_cents,
                'metadata' => ['booking_reference' => $booking->reference],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    /**
     * A session that is still open has not been paid for, so the booking must
     * stay pending even though the event says the checkout completed.
     */
    public function test_an_unpaid_session_does_not_confirm_the_booking(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => [
                'id' => 'cs_test_unpaid',
                'payment_status' => 'unpaid',
                'amount_total' => $booking->amount_cents,
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    /**
     * A session that took a different amount than the booking records must not
     * confirm the booking.
     */
    public function test_a_session_that_charged_the_wrong_amount_is_ignored(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => [
                'id' => 'cs_test_wrong_amount',
                'payment_status' => 'paid',
                'amount_total' => $booking->amount_cents + 1000,
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    /**
     * A session belonging to another booking must not confirm this one.
     */
    public function test_a_session_for_another_booking_is_ignored(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['stripe_checkout_session_id' => 'cs_test_mine'])->save();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => [
                'id' => 'cs_test_someone_else',
                'payment_status' => 'paid',
                'amount_total' => $booking->amount_cents,
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    /**
     * Some payment methods settle after the checkout completes.
     */
    public function test_a_delayed_payment_success_confirms_the_booking(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.async_payment_succeeded',
            'object' => [
                'id' => 'cs_test_async',
                'payment_intent' => 'pi_test_async',
                'payment_status' => 'paid',
                'amount_total' => $booking->amount_cents,
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_a_failed_delayed_payment_cancels_the_booking(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.async_payment_failed',
            'object' => [
                'id' => 'cs_test_async_failed',
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $this->assertSame('cancelled', $booking->fresh()->status->value);
    }

    public function test_an_expired_checkout_cancels_the_booking(): void
    {
        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.expired',
            'object' => [
                'id' => 'cs_test_125',
                'metadata' => ['booking_id' => (string) $booking->id],
            ],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200);

        $booking->refresh();

        $this->assertSame('cancelled', $booking->status->value);
        $this->assertNotNull($booking->cancelled_at);
    }

    public function test_an_unhandled_event_type_is_acknowledged(): void
    {
        [$payload, $signature] = $this->signedPayload([
            'type' => 'customer.created',
            'object' => ['id' => 'cus_test_1'],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(200)->assertJson(['received' => true]);
    }

    public function test_a_webhook_without_a_configured_secret_is_rejected(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $booking = $this->booking();

        [$payload, $signature] = $this->signedPayload([
            'type' => 'checkout.session.completed',
            'object' => ['metadata' => ['booking_id' => (string) $booking->id]],
        ]);

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload,
        )->assertStatus(400);

        $this->assertSame('pending', $booking->fresh()->status->value);
    }

    /**
     * The webhook lives in the "web" middleware group, which normally demands
     * a CSRF token. Stripe cannot send one, so the path must be exempt.
     */
    public function test_the_webhook_route_is_exempt_from_csrf_protection(): void
    {
        $this->app->instance('env', 'production');

        $this->call(
            'POST',
            '/webhooks/stripe',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't=123,v1=deadbeef'],
            '{}',
        )->assertStatus(400)->assertJson(['error' => 'Invalid signature.']);
    }

    /**
     * Guard against exempting too much: every other web route keeps the
     * CSRF token requirement.
     */
    public function test_other_web_routes_still_require_a_csrf_token(): void
    {
        $this->app->instance('env', 'production');

        $this->post('/login', [
            'email' => 'someone@example.com',
            'password' => 'secret-password',
        ])->assertStatus(419);
    }

    public function test_only_the_webhook_path_is_excluded_from_csrf_verification(): void
    {
        $middleware = $this->app->make(PreventRequestForgery::class);

        $excluded = $middleware->getExcludedPaths();

        $this->assertNotEmpty($excluded);

        $this->assertTrue(
            collect($excluded)->contains(fn (string $pattern) => Request::create('/webhooks/stripe')->is($pattern)),
            'The Stripe webhook path must be excluded from CSRF verification.',
        );

        $this->assertFalse(
            collect($excluded)->contains(fn (string $pattern) => Request::create('/login')->is($pattern)),
            'Only the webhook path may be excluded from CSRF verification.',
        );
    }
}
