<?php

namespace Tests\Feature;

use App\Enums\RecurrenceType;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public landing page and the catalogue that sits behind it.
 */
class PublicCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $organisation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organisation = Organisation::factory()->create(['name' => 'Brightwave Events']);
    }

    /**
     * A published event with one upcoming date and one session on it.
     */
    private function publishedEvent(array $attributes = []): Event
    {
        $event = Event::factory()->published()->forOrganisation($this->organisation)->create($attributes);

        $occurrence = $event->occurrences()->create([
            'date' => today()->addDays(21),
            'status' => 'scheduled',
        ]);

        EventSession::factory()->create([
            'event_id' => $event->id,
            'event_occurrence_id' => $occurrence->id,
        ]);

        return $event->fresh();
    }

    public function test_the_landing_page_shows_published_upcoming_events(): void
    {
        $this->publishedEvent(['title' => 'Autumn Summit']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Autumn Summit');
        $response->assertSee('Upcoming events');
        $response->assertSee('Brightwave Events');
    }

    public function test_the_landing_page_hides_draft_and_past_events(): void
    {
        Event::factory()->draft()->forOrganisation($this->organisation)->create(['title' => 'Hidden Draft']);

        $past = Event::factory()->published()->forOrganisation($this->organisation)->create(['title' => 'Past Event']);
        $past->occurrences()->create(['date' => today()->subDays(3), 'status' => 'scheduled']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('Hidden Draft');
        $response->assertDontSee('Past Event');
    }

    public function test_the_landing_page_shows_the_upcoming_dates_of_an_event(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);

        $response = $this->get('/');

        $response->assertSee($event->occurrences()->first()->date->format('D j M Y'));
        $response->assertSee('1 date(s)');
        $response->assertSee('1 session(s)');
    }

    public function test_the_landing_page_shows_at_most_six_events(): void
    {
        foreach (range(1, 8) as $index) {
            $this->publishedEvent([
                'title' => 'Event '.$index,
                'start_date' => today()->addDays($index),
            ]);
        }

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Event 1');
        $response->assertDontSee('Event 8');
    }

    public function test_the_landing_page_links_to_the_catalogue(): void
    {
        $response = $this->get('/');

        $response->assertSee(route('events.index'), escape: false);
    }

    public function test_the_landing_page_explains_when_there_is_nothing_to_show(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('No published events yet');
    }

    public function test_the_catalogue_counts_only_upcoming_dates_and_sessions(): void
    {
        $event = $this->publishedEvent(['title' => 'Autumn Summit']);

        $past = $event->occurrences()->create([
            'date' => today()->subDays(3),
            'status' => 'scheduled',
        ]);

        EventSession::factory()->create([
            'event_id' => $event->id,
            'event_occurrence_id' => $past->id,
        ]);

        $response = $this->get('/events');

        $response->assertOk();
        $response->assertSee('1 date(s)');
        $response->assertSee('1 session(s)');
    }

    public function test_events_are_ordered_by_the_date_they_next_happen(): void
    {
        // Started long ago but still has a date next month.
        $recurring = $this->publishedEvent([
            'title' => 'Recurring Event',
            'start_date' => today()->subDays(10),
            'recurrence_type' => RecurrenceType::Weekly,
        ]);
        $recurring->occurrences()->create(['date' => today()->addDays(40), 'status' => 'scheduled']);

        // Starts tomorrow, but its next date is sooner than the recurring one.
        $soon = $this->publishedEvent([
            'title' => 'Soon Event',
            'start_date' => today()->addDays(1),
        ]);
        $soon->occurrences()->create(['date' => today()->addDays(2), 'status' => 'scheduled']);

        $response = $this->get('/events');

        $response->assertOk();

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'Recurring Event'),
            strpos($content, 'Soon Event'),
            'The event happening sooner should be listed first, even though it started later.',
        );
    }
}
