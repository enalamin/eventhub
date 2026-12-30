<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RecurrenceType;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Services\EventScheduleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample events so the catalogue, the event builder and the booking flow all
 * have something to show right after installation.
 *
 * Run with: php artisan db:seed --class=DemoEventSeeder
 */
class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $organisations = Organisation::query()->pluck('id', 'slug');

        if ($organisations->isEmpty()) {
            $this->command?->warn('No organisations found. Run the DemoDataSeeder first.');

            return;
        }

        $organiser = User::query()->where('role', 'organiser')->first();

        $events = [
            [
                'organisation' => 'brightwave-events',
                'title' => 'Autumn Product Summit',
                'summary' => 'A one day conference on building products people love.',
                'description' => "Join the Brightwave team and a hundred peers for a day of talks, workshops and good coffee.\n\nThe summit covers product discovery, delivery and the numbers behind it.",
                'venue' => 'Riverside Hall',
                'address' => '12 Quayside',
                'city' => 'Manchester',
                'recurrence_type' => RecurrenceType::None,
                'start_date' => Carbon::now()->addDays(21)->toDateString(),
                'capacity' => 150,
                'price_cents' => 14900,
                'currency' => 'GBP',
                'sessions' => [
                    ['title' => 'Doors open and coffee', 'starts_at' => '09:00', 'ends_at' => '09:30', 'price_cents' => 0, 'capacity' => 150],
                    ['title' => 'Opening keynote', 'starts_at' => '09:30', 'ends_at' => '10:30', 'price_cents' => 0, 'capacity' => 150],
                    ['title' => 'Workshop: discovery', 'starts_at' => '11:00', 'ends_at' => '12:30', 'price_cents' => 4900, 'capacity' => 40],
                    ['title' => 'Lunch', 'starts_at' => '12:30', 'ends_at' => '13:30', 'price_cents' => 0, 'capacity' => 150],
                    ['title' => 'Panel: what shipped', 'starts_at' => '13:30', 'ends_at' => '14:30', 'price_cents' => 0, 'capacity' => 150],
                ],
            ],
            [
                'organisation' => 'brightwave-events',
                'title' => 'Tuesday Design Clinic',
                'summary' => 'A hands on clinic every other Tuesday.',
                'description' => 'Bring a problem from your own product. Two hours, one facilitator, a small group of no more than twenty people.',
                'venue' => 'Studio 4, Northern Quarter',
                'address' => '8 Berry Street',
                'city' => 'Manchester',
                'recurrence_type' => RecurrenceType::Weekly,
                'recurrence_interval' => 2,
                'recurrence_days' => [2],
                'recurrence_count' => 6,
                'start_date' => Carbon::now()->addDays(14)->startOfWeek(Carbon::MONDAY)->addDay()->toDateString(),
                'capacity' => 20,
                'price_cents' => 7500,
                'currency' => 'GBP',
                'sessions' => [
                    ['title' => 'Clinic session', 'starts_at' => '10:00', 'ends_at' => '12:00', 'price_cents' => 7500, 'capacity' => 20],
                ],
            ],
            [
                'organisation' => 'northstar-conferences',
                'title' => 'Monthly Leadership Forum',
                'summary' => 'One morning each month for people leaders.',
                'description' => 'A short, practical session on hiring, feedback and keeping a team together through a busy quarter.',
                'venue' => 'The Grand Hall',
                'address' => '200 Central Park',
                'city' => 'New York',
                'recurrence_type' => RecurrenceType::Monthly,
                'recurrence_interval' => 1,
                'recurrence_count' => 4,
                'start_date' => Carbon::now()->addDays(10)->toDateString(),
                'capacity' => 80,
                'price_cents' => 5000,
                'currency' => 'USD',
                'sessions' => [
                    ['title' => 'Leadership briefing', 'starts_at' => '09:00', 'ends_at' => '10:00', 'price_cents' => 0, 'capacity' => 80],
                    ['title' => 'Roundtable', 'starts_at' => '10:15', 'ends_at' => '11:15', 'price_cents' => 5000, 'capacity' => 80],
                ],
            ],
            [
                'organisation' => 'summit-live',
                'title' => 'Pop Up Screening Series',
                'summary' => 'A short film every fortnight in the old cinema.',
                'description' => 'Bring a friend, watch something unexpected, and stay for the bar afterwards.',
                'venue' => 'The Old Cinema',
                'address' => '5 Harbour Road',
                'city' => 'Miami',
                'recurrence_type' => RecurrenceType::Custom,
                'recurrence_interval' => 14,
                'recurrence_count' => 4,
                'start_date' => Carbon::now()->addDays(9)->toDateString(),
                'capacity' => 120,
                'price_cents' => 1200,
                'currency' => 'USD',
                'sessions' => [
                    ['title' => 'Doors', 'starts_at' => '19:00', 'ends_at' => '19:30', 'price_cents' => 0, 'capacity' => 120],
                    ['title' => 'Screening', 'starts_at' => '19:30', 'ends_at' => '21:45', 'price_cents' => 1200, 'capacity' => 120],
                ],
            ],
            [
                'organisation' => 'harbour-pine-weddings',
                'title' => 'Wedding Planning Masterclass',
                'summary' => 'A full day masterclass for couples planning their own wedding.',
                'description' => 'Vendors, budgets, timelines and the conversations nobody tells you about. Bring a notebook.',
                'venue' => 'The Glasshouse',
                'address' => '42 Harbour Lane',
                'city' => 'Seattle',
                'recurrence_type' => RecurrenceType::None,
                'start_date' => Carbon::now()->addDays(35)->toDateString(),
                'end_date' => Carbon::now()->addDays(36)->toDateString(),
                'capacity' => 60,
                'price_cents' => 19900,
                'currency' => 'USD',
                'sessions' => [
                    ['title' => 'Morning session', 'starts_at' => '10:00', 'ends_at' => '12:00', 'price_cents' => 0, 'capacity' => 60],
                    ['title' => 'Afternoon session', 'starts_at' => '13:00', 'ends_at' => '15:00', 'price_cents' => 0, 'capacity' => 60],
                ],
            ],
            [
                'organisation' => 'northstar-conferences',
                'title' => 'Winter Strategy Summit (draft)',
                'summary' => 'Still being planned.',
                'description' => 'A draft event that is not visible to customers yet.',
                'venue' => 'To be confirmed',
                'city' => 'New York',
                'recurrence_type' => RecurrenceType::None,
                'start_date' => Carbon::now()->addDays(60)->toDateString(),
                'capacity' => 200,
                'price_cents' => 29900,
                'currency' => 'USD',
                'status' => EventStatus::Draft,
                'sessions' => [],
            ],
        ];

        $scheduler = app(EventScheduleService::class);

        foreach ($events as $data) {
            $organisationId = $organisations->get($data['organisation']);

            if (! $organisationId) {
                continue;
            }

            $slug = str($data['title'])->slug()->value();

            if (Event::query()->where('organisation_id', $organisationId)->where('slug', $slug)->exists()) {
                continue;
            }

            $sessions = $data['sessions'];
            unset($data['sessions'], $data['organisation']);

            $event = new Event;
            $event->forceFill([
                ...$data,
                'organisation_id' => $organisationId,
                'created_by' => $organiser?->id,
                'slug' => $slug,
                'timezone' => 'UTC',
                'max_per_order' => 10,
                'session_template' => $sessions,
                'status' => $data['status'] ?? EventStatus::Published,
                'published_at' => ($data['status'] ?? EventStatus::Published) === EventStatus::Published ? now() : null,
            ]);

            $event->save();

            $scheduler->sync($event);
        }
    }
}
