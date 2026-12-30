<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventOccurrence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventOccurrence>
 */
class EventOccurrenceFactory extends Factory
{
    protected $model = EventOccurrence::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'date' => today()->addDays(7),
            'status' => 'scheduled',
            'capacity' => null,
            'notes' => null,
        ];
    }

    public function on(string $date): static
    {
        return $this->state(fn () => ['date' => $date]);
    }

    /**
     * Defined explicitly so Laravel's magic "for" relationship is not used.
     */
    public function forEvent(Event $event): static
    {
        return $this->state(fn () => ['event_id' => $event->id]);
    }

    public function manual(): static
    {
        return $this->state(fn () => ['source' => 'manual']);
    }

    public function past(): static
    {
        return $this->state(fn () => ['date' => today()->subDays(3)]);
    }
}
