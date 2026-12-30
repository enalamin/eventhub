<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\EventSession;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $organisation;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organisation = Organisation::factory()->create(['name' => 'Brightwave Events']);
        $this->customer = User::factory()->customer()->create();
    }

    /**
     * A published event with one upcoming date.
     */
    private function publishedEvent(array $attributes = []): Event
    {
        $event = Event::factory()->published()->forOrganisation($this->organisation)->create($attributes);

        $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        return $event->fresh();
    }

    public function test_a_guest_can_browse_the_event_catalogue(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);

        $response = $this->get('/events');

        $response->assertOk();
        $response->assertSee('Autumn Summit');

        $this->get('/events/'.$event->id)->assertOk()->assertSee('Autumn Summit');
    }

    public function test_the_catalogue_only_shows_published_upcoming_events(): void
    {
        $this->publishedEvent(['title' => 'Visible Event']);

        Event::factory()->draft()->forOrganisation($this->organisation)->create(['title' => 'Hidden Draft']);

        $past = Event::factory()->published()->forOrganisation($this->organisation)->create(['title' => 'Past Event']);
        $past->occurrences()->create(['date' => today()->subDays(3), 'status' => 'scheduled']);

        $response = $this->get('/events');

        $response->assertOk();
        $response->assertSee('Visible Event');
        $response->assertDontSee('Hidden Draft');
        $response->assertDontSee('Past Event');
    }

    public function test_a_draft_event_page_is_not_reachable(): void
    {
        $event = Event::factory()->draft()->forOrganisation($this->organisation)->create();

        $this->get('/events/'.$event->id)->assertNotFound();
    }

    public function test_a_guest_is_sent_to_the_login_page_when_booking(): void
    {
        $event = $this->publishedEvent();

        $this->post('/events/'.$event->id.'/book')->assertRedirect(route('login'));
    }

    public function test_a_customer_books_the_whole_event(): void
    {
        $event = $this->publishedEvent(['price_cents' => 2500, 'max_per_order' => 5]);

        $response = $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', [
            'quantity' => 2,
        ]);

        $booking = Booking::query()->firstOrFail();

        $response->assertRedirect(route('customer.bookings.show', $booking));
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame($event->id, $booking->event_id);
        $this->assertNull($booking->event_occurrence_id);
        $this->assertNull($booking->event_session_id);
        $this->assertSame(2, $booking->quantity);
        $this->assertSame(5000, $booking->amount_cents);
        $this->assertSame('confirmed', $booking->status->value);
    }

    public function test_a_customer_books_a_single_date(): void
    {
        $event = $this->publishedEvent(['price_cents' => 3000]);
        $occurrence = $event->occurrences()->first();

        $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', [
            'occurrence_id' => $occurrence->id,
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $this->assertSame($occurrence->id, $booking->event_occurrence_id);
        $this->assertNull($booking->event_session_id);
        $this->assertSame(3000, $booking->amount_cents);
    }

    public function test_a_customer_books_a_single_session(): void
    {
        $event = $this->publishedEvent(['price_cents' => 3000]);
        $occurrence = $event->occurrences()->first();
        $session = EventSession::factory()->forOccurrence($occurrence)->create([
            'title' => 'Keynote',
            'price_cents' => 1500,
            'capacity' => 30,
        ]);

        $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', [
            'occurrence_id' => $occurrence->id,
            'session_id' => $session->id,
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $this->assertSame($occurrence->id, $booking->event_occurrence_id);
        $this->assertSame($session->id, $booking->event_session_id);
        $this->assertSame(1500, $booking->amount_cents);
    }

    public function test_the_combined_selection_field_books_a_session(): void
    {
        $event = $this->publishedEvent(['price_cents' => 3000]);
        $occurrence = $event->occurrences()->first();
        $session = EventSession::factory()->forOccurrence($occurrence)->create(['price_cents' => 1500]);

        $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', [
            'selection' => $occurrence->id.':'.$session->id,
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $this->assertSame($session->id, $booking->event_session_id);
        $this->assertSame(1500, $booking->amount_cents);
    }

    public function test_a_selection_from_another_event_is_ignored(): void
    {
        $event = $this->publishedEvent(['price_cents' => 3000]);
        $other = $this->publishedEvent(['price_cents' => 3000]);
        $otherOccurrence = $other->occurrences()->first();

        $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', [
            'selection' => $otherOccurrence->id.':',
            'quantity' => 1,
        ]);

        $booking = Booking::query()->firstOrFail();

        $this->assertNull($booking->event_occurrence_id);
        $this->assertNull($booking->event_session_id);
    }

    public function test_a_draft_event_cannot_be_booked(): void
    {
        $event = Event::factory()->draft()->forOrganisation($this->organisation)->create();
        $event->occurrences()->create(['date' => today()->addDays(10), 'status' => 'scheduled']);

        $this->actingAs($this->customer)
            ->post('/events/'.$event->id.'/book')
            ->assertSessionHasErrors('event');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_the_session_capacity_is_enforced(): void
    {
        $event = $this->publishedEvent();
        $occurrence = $event->occurrences()->first();
        $session = EventSession::factory()->forOccurrence($occurrence)->create([
            'price_cents' => 1000,
            'capacity' => 2,
        ]);

        Booking::factory()
            ->forEvent($event)
            ->forUser($this->customer)
            ->confirmed()
            ->create([
                'event_occurrence_id' => $occurrence->id,
                'event_session_id' => $session->id,
                'quantity' => 2,
            ]);

        $this->actingAs($this->customer)
            ->post('/events/'.$event->id.'/book', [
                'occurrence_id' => $occurrence->id,
                'session_id' => $session->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_the_maximum_per_order_is_enforced(): void
    {
        $event = $this->publishedEvent(['max_per_order' => 2, 'capacity' => 100]);

        $this->actingAs($this->customer)
            ->post('/events/'.$event->id.'/book', ['quantity' => 3])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_the_event_capacity_is_enforced_for_the_whole_event(): void
    {
        $event = $this->publishedEvent(['capacity' => 1, 'max_per_order' => 5]);

        $this->actingAs($this->customer)->post('/events/'.$event->id.'/book', ['quantity' => 1]);

        $this->actingAs($this->customer)
            ->post('/events/'.$event->id.'/book', ['quantity' => 1])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_a_customer_only_sees_their_own_bookings(): void
    {
        $event = $this->publishedEvent();
        $other = User::factory()->customer()->create();

        $booking = Booking::factory()->forEvent($event)->forUser($other)->confirmed()->create();

        $this->actingAs($this->customer)->get('/account/bookings')->assertOk()->assertDontSee($booking->reference);
        $this->actingAs($this->customer)->get('/account/bookings/'.$booking->id)->assertForbidden();
    }

    public function test_a_customer_cancels_a_pending_booking(): void
    {
        $event = $this->publishedEvent();
        $booking = Booking::factory()->forEvent($event)->forUser($this->customer)->pending()->create();

        $this->actingAs($this->customer)
            ->delete('/account/bookings/'.$booking->id)
            ->assertRedirect(route('customer.bookings.index'));

        $this->assertSame('cancelled', $booking->fresh()->status->value);
        $this->assertNotNull($booking->fresh()->cancelled_at);
    }

    public function test_a_confirmed_booking_cannot_be_cancelled_by_the_customer(): void
    {
        $event = $this->publishedEvent();
        $booking = Booking::factory()->forEvent($event)->forUser($this->customer)->confirmed()->create();

        $this->actingAs($this->customer)
            ->delete('/account/bookings/'.$booking->id)
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $booking->fresh()->status->value);
    }

    public function test_an_organiser_cannot_book_an_event(): void
    {
        $event = $this->publishedEvent();
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->organisation->id]);

        $this->actingAs($organiser)
            ->post('/events/'.$event->id.'/book')
            ->assertRedirect(route('organiser.dashboard'));
    }

    public function test_the_event_page_lists_its_dates_and_sessions(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);
        $occurrence = $event->occurrences()->first();
        EventSession::factory()->forOccurrence($occurrence)->create(['title' => 'Closing Keynote']);

        $response = $this->actingAs($this->customer)->get('/events/'.$event->id);

        $response->assertOk();
        $response->assertSee('Closing Keynote');
        $response->assertSee($occurrence->label());
    }

    public function test_a_past_date_cannot_be_booked(): void
    {
        $event = $this->publishedEvent();
        $occurrence = $event->occurrences()->first();
        $occurrence->update(['date' => Carbon::parse(today()->subDay())]);

        // The event still has a future date, so it is bookable as a whole.
        $event->occurrences()->create([
            'date' => today()->addDays(30),
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->customer)
            ->post('/events/'.$event->id.'/book', [
                'occurrence_id' => $occurrence->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('occurrence');

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_the_customer_can_list_and_open_their_bookings(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);
        $booking = Booking::factory()->forEvent($event)->forUser($this->customer)->confirmed()->create();

        $this->actingAs($this->customer)->get('/account/bookings')->assertOk()->assertSee($booking->reference);
        $this->actingAs($this->customer)->get('/account/bookings/'.$booking->id)->assertOk()->assertSee('Autumn Summit');
    }

    public function test_the_ticket_page_shows_the_session_time_range(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);
        $occurrence = $event->occurrences()->first();
        $session = EventSession::factory()->forOccurrence($occurrence)->create([
            'title' => 'Closing Keynote',
            'starts_at' => '16:00',
            'ends_at' => '17:30',
        ]);

        $booking = Booking::factory()
            ->forEvent($event)
            ->forUser($this->customer)
            ->confirmed()
            ->create([
                'event_occurrence_id' => $occurrence->id,
                'event_session_id' => $session->id,
            ]);

        $this->actingAs($this->customer)
            ->get('/account/bookings/'.$booking->id)
            ->assertOk()
            ->assertSee('Closing Keynote')
            ->assertSee('16:00')
            ->assertSee('17:30');
    }

    public function test_the_bookings_list_shows_the_session_and_date(): void
    {
        $event = $this->publishedEvent();
        $occurrence = $event->occurrences()->first();
        $session = EventSession::factory()->forOccurrence($occurrence)->create([
            'title' => 'Closing Keynote',
        ]);

        Booking::factory()
            ->forEvent($event)
            ->forUser($this->customer)
            ->confirmed()
            ->create([
                'event_occurrence_id' => $occurrence->id,
                'event_session_id' => $session->id,
            ]);

        $this->actingAs($this->customer)
            ->get('/account/bookings')
            ->assertOk()
            ->assertSee('Closing Keynote')
            ->assertSee($occurrence->label());
    }

    public function test_a_cancelled_date_is_hidden_from_the_event_page(): void
    {
        $event = $this->publishedEvent();
        $occurrence = EventOccurrence::factory()->forEvent($event)->create([
            'date' => today()->addDays(30),
            'status' => 'cancelled',
        ]);

        $this->get('/events/'.$event->id)->assertOk()->assertDontSee($occurrence->label());
    }
}
