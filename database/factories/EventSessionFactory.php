<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\EventSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSession>
 */
class EventSessionFactory extends Factory
{
    protected $model = EventSession::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('09:00', '15:00');

        return [
            'event_id' => Event::factory(),
            'event_occurrence_id' => EventOccurrence::factory(),
            'title' => fake()->randomElement(['Workshop', 'Keynote', 'Panel', 'Breakout', 'Networking', 'Masterclass']),
            'description' => fake()->sentence(),
            'starts_at' => $start->format('H:i:s'),
            'ends_at' => (clone $start)->modify('+1 hour')->format('H:i:s'),
            'price_cents' => 2500,
            'capacity' => 50,
            'sort_order' => 0,
        ];
    }

    /**
     * Defined explicitly so Laravel's magic "for" relationship is not used.
     */
    public function forOccurrence(EventOccurrence $occurrence): static
    {
        return $this->state(fn () => [
            'event_id' => $occurrence->event_id,
            'event_occurrence_id' => $occurrence->id,
        ]);
    }
}
