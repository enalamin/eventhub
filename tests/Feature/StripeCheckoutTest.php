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

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
    {
        static::$lastRequest = [
            'method' => $method,
            'url' => $absUrl,
            'params' => $params,
        ];

        $body = json_encode([
            'id' => 'cs_test_123',
            'object' => 'checkout.session',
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

        FakeStripeClient::$lastRequest = null;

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
}
