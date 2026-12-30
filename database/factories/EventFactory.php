<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\RecurrenceType;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->catchPhrase();
        $startDate = today()->addDays(14);

        return [
            'organisation_id' => Organisation::factory(),
            'created_by' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 999999),
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'venue' => fake()->company().' '.fake()->buildingNumber(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'timezone' => 'UTC',
            'status' => EventStatus::Draft,
            'recurrence_type' => RecurrenceType::None,
            'start_date' => $startDate,
            'end_date' => $startDate,
            'capacity' => 100,
            'price_cents' => 2500,
            'currency' => 'USD',
            'max_per_order' => 10,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => EventStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => EventStatus::Draft]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => EventStatus::Cancelled]);
    }

    public function oneOff(): static
    {
        return $this->state(fn () => [
            'recurrence_type' => RecurrenceType::None,
            'recurrence_interval' => null,
            'recurrence_days' => null,
            'recurrence_end_date' => null,
            'recurrence_count' => null,
        ]);
    }

    public function weekly(int $interval = 1, array $days = [1]): static
    {
        return $this->state(fn () => [
            'recurrence_type' => RecurrenceType::Weekly,
            'recurrence_interval' => $interval,
            'recurrence_days' => $days,
            'recurrence_count' => 8,
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn () => [
            'recurrence_type' => RecurrenceType::Monthly,
            'recurrence_interval' => 1,
            'recurrence_count' => 6,
        ]);
    }

    public function custom(int $days = 3): static
    {
        return $this->state(fn () => [
            'recurrence_type' => RecurrenceType::Custom,
            'recurrence_interval' => $days,
            'recurrence_count' => 10,
        ]);
    }

    public function forOrganisation(Organisation $organisation): static
    {
        return $this->state(fn () => ['organisation_id' => $organisation->id]);
    }

    public function createdBy(User $user): static
    {
        return $this->state(fn () => ['created_by' => $user->id]);
    }

    public function free(): static
    {
        return $this->state(fn () => ['price_cents' => 0]);
    }
}
