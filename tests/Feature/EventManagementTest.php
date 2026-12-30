<?php

namespace Tests\Feature;

use App\Enums\RecurrenceType;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $brightwave;

    private Organisation $northstar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brightwave = Organisation::factory()->create(['name' => 'Brightwave Events']);
        $this->northstar = Organisation::factory()->create(['name' => 'Northstar Conferences']);
    }

    public function test_an_organiser_sees_only_the_events_of_their_own_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        Event::factory()->published()->forOrganisation($this->brightwave)->create(['title' => 'Own Event']);
        Event::factory()->published()->forOrganisation($this->northstar)->create(['title' => 'Foreign Event']);

        $response = $this->actingAs($organiser)->get('/organiser/events');

        $response->assertOk();
        $response->assertSee('Own Event');
        $response->assertDontSee('Foreign Event');
    }

    public function test_an_organiser_cannot_open_an_event_of_another_organisation(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);
        $event = Event::factory()->published()->forOrganisation($this->northstar)->create();

        $this->actingAs($organiser)->get("/organiser/events/{$event->id}")->assertForbidden();
    }

    public function test_an_organiser_creates_a_one_off_event_with_its_sessions(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $response = $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Autumn Summit',
            'summary' => 'A one day conference',
            'description' => 'Talks and workshops.',
            'venue' => 'Riverside Hall',
            'city' => 'Manchester',
            'recurrence_type' => 'none',
            'start_date' => '2026-03-10',
            'end_date' => '2026-03-10',
            'price' => '49.00',
            'currency' => 'GBP',
            'capacity' => 120,
            'max_per_order' => 5,
            'status' => 'published',
            'sessions' => [
                ['title' => 'Doors open', 'starts_at' => '09:00', 'ends_at' => '09:30', 'price' => '0', 'capacity' => ''],
                ['title' => 'Keynote', 'starts_at' => '09:30', 'ends_at' => '10:30', 'price' => '15.00', 'capacity' => '80'],
            ],
        ]);

        $event = Event::query()->firstOrFail();

        $response->assertRedirect(route('organiser.events.show', $event));
        $this->assertSame('Autumn Summit', $event->title);
        $this->assertSame($this->brightwave->id, $event->organisation_id);
        $this->assertSame(4900, $event->price_cents);
        $this->assertSame('published', $event->status->value);
        $this->assertNotNull($event->published_at);

        // A one-off event produces exactly one date.
        $this->assertSame(1, $event->occurrences()->count());
        $this->assertSame('2026-03-10', $event->occurrences()->first()->date->toDateString());

        // Both sessions are copied onto that date.
        $this->assertSame(2, $event->sessions()->count());
        $this->assertSame('Doors open', $event->sessions()->orderBy('sort_order')->first()->title);
    }

    public function test_a_weekly_event_materialises_every_selected_weekday(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Tuesday Workshop',
            'recurrence_type' => 'weekly',
            'recurrence_interval' => 2,
            'recurrence_days' => [1, 3],
            'recurrence_count' => 6,
            'start_date' => '2026-03-02',
            'price' => '25.00',
            'currency' => 'GBP',
            'sessions' => [
                ['title' => 'Session', 'starts_at' => '10:00', 'ends_at' => '11:00'],
            ],
        ])->assertRedirect();

        $event = Event::query()->firstOrFail();

        $this->assertSame(RecurrenceType::Weekly, $event->recurrence_type);
        $this->assertSame(6, $event->occurrences()->count());

        $dates = $event->occurrences()->orderBy('date')->pluck('date')->map(fn ($date) => $date->toDateString())->all();

        $this->assertSame([
            '2026-03-02',
            '2026-03-04',
            '2026-03-16',
            '2026-03-18',
            '2026-03-30',
            '2026-04-01',
        ], $dates);

        // The session is copied onto every date.
        $this->assertSame(6, $event->sessions()->count());
    }

    public function test_a_biweekly_event_skips_the_in_between_week(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Fortnightly Class',
            'recurrence_type' => 'weekly',
            'recurrence_interval' => 2,
            'recurrence_days' => [1],
            'recurrence_count' => 4,
            'start_date' => '2026-03-02',
            'price' => '10.00',
            'currency' => 'GBP',
        ])->assertRedirect();

        $event = Event::query()->firstOrFail();

        $dates = $event->occurrences()->orderBy('date')->pluck('date')->map(fn ($date) => $date->toDateString())->all();

        $this->assertSame([
            '2026-03-02',
            '2026-03-16',
            '2026-03-30',
            '2026-04-13',
        ], $dates);
    }

    public function test_a_monthly_event_clamps_to_the_last_day_of_short_months(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Monthly Meetup',
            'recurrence_type' => 'monthly',
            'recurrence_interval' => 1,
            'recurrence_count' => 4,
            'start_date' => '2026-01-31',
            'price' => '5.00',
            'currency' => 'GBP',
        ])->assertRedirect();

        $event = Event::query()->firstOrFail();

        $dates = $event->occurrences()->orderBy('date')->pluck('date')->map(fn ($date) => $date->toDateString())->all();

        $this->assertSame([
            '2026-01-31',
            '2026-02-28',
            '2026-03-31',
            '2026-04-30',
        ], $dates);
    }

    public function test_a_custom_interval_event_repeats_every_set_number_of_days(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Fortnightly Clinic',
            'recurrence_type' => 'custom',
            'recurrence_interval' => 10,
            'recurrence_count' => 3,
            'start_date' => '2026-04-01',
            'price' => '30.00',
            'currency' => 'GBP',
        ])->assertRedirect();

        $event = Event::query()->firstOrFail();

        $dates = $event->occurrences()->orderBy('date')->pluck('date')->map(fn ($date) => $date->toDateString())->all();

        $this->assertSame(['2026-04-01', '2026-04-11', '2026-04-21'], $dates);
    }

    public function test_a_recurring_event_needs_a_limit(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Endless Event',
            'recurrence_type' => 'weekly',
            'recurrence_interval' => 1,
            'recurrence_days' => [1],
            'start_date' => '2026-03-02',
            'price' => '10.00',
            'currency' => 'GBP',
        ])->assertSessionHasErrors('recurrence_count');
    }

    public function test_a_weekly_event_needs_at_least_one_weekday(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Dayless Event',
            'recurrence_type' => 'weekly',
            'recurrence_interval' => 1,
            'recurrence_count' => 4,
            'start_date' => '2026-03-02',
            'price' => '10.00',
            'currency' => 'GBP',
        ])->assertSessionHasErrors('recurrence_days');
    }

    public function test_a_session_must_end_after_it_starts(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($organiser)->post('/organiser/events', [
            'title' => 'Backwards Session',
            'recurrence_type' => 'none',
            'start_date' => '2026-03-10',
            'price' => '10.00',
            'currency' => 'GBP',
            'sessions' => [
                ['title' => 'Broken', 'starts_at' => '11:00', 'ends_at' => '10:00'],
            ],
        ])->assertSessionHasErrors('sessions.0.ends_at');
    }

    public function test_publishing_and_unpublishing_controls_customer_visibility(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);
        $event = Event::factory()->draft()->forOrganisation($this->brightwave)->create();

        $this->actingAs($organiser)->patch("/organiser/events/{$event->id}/status");

        $this->assertSame('published', $event->fresh()->status->value);

        $this->actingAs($organiser)->patch("/organiser/events/{$event->id}/status");

        $this->assertSame('draft', $event->fresh()->status->value);
    }

    public function test_an_organiser_can_add_a_single_date_to_a_one_off_event(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);
        $event = Event::factory()->forOrganisation($this->brightwave)->create([
            'recurrence_type' => RecurrenceType::None,
            'start_date' => Carbon::parse('2026-03-10'),
            'end_date' => Carbon::parse('2026-03-10'),
        ]);
        $event->occurrences()->create(['date' => '2026-03-10', 'status' => 'scheduled']);

        $this->actingAs($organiser)->post("/organiser/events/{$event->id}/dates", [
            'date' => '2026-03-20',
        ])->assertRedirect();

        $this->assertSame(2, $event->occurrences()->count());
        $this->assertTrue($event->occurrences()->whereDate('date', '2026-03-20')->exists());
    }

    public function test_a_date_with_bookings_cannot_be_removed(): void
    {
        $organiser = User::factory()->organiser()->create(['organisation_id' => $this->brightwave->id]);
        $event = Event::factory()->forOrganisation($this->brightwave)->create();
        $occurrence = EventOccurrence::factory()->forEvent($event)->create(['date' => '2026-03-10']);

        Booking::factory()
            ->forEvent($event)
            ->confirmed()
            ->create(['event_occurrence_id' => $occurrence->id]);

        $this->actingAs($organiser)
            ->delete("/organiser/events/{$event->id}/dates/{$occurrence->id}")
            ->assertRedirect();

        $this->assertSame(1, $event->occurrences()->count());
    }

    public function test_an_admin_can_manage_their_own_organisations_events(): void
    {
        $admin = User::factory()->admin()->create(['organisation_id' => $this->brightwave->id]);

        $response = $this->actingAs($admin)->get('/admin/events');

        $response->assertOk();
    }

    public function test_a_super_admin_sees_events_of_every_organisation(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        Event::factory()->published()->forOrganisation($this->brightwave)->create(['title' => 'Brightwave Event']);
        Event::factory()->published()->forOrganisation($this->northstar)->create(['title' => 'Northstar Event']);

        $response = $this->actingAs($superAdmin)->get('/admin/events');

        $response->assertOk();
        $response->assertSee('Brightwave Event');
        $response->assertSee('Northstar Event');
    }

    public function test_a_customer_cannot_reach_the_event_management_screens(): void
    {
        $customer = User::factory()->customer()->create(['organisation_id' => $this->brightwave->id]);

        $this->actingAs($customer)->get('/organiser/events')->assertRedirect(route('customer.dashboard'));
        $this->actingAs($customer)->get('/admin/events')->assertRedirect(route('customer.dashboard'));
    }
}
