<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'event_id' => Event::factory(),
            'event_occurrence_id' => null,
            'event_session_id' => null,
            'quantity' => 1,
            'amount_cents' => 2500,
            'currency' => 'USD',
            'status' => BookingStatus::Confirmed,
            'reference' => Booking::generateReference(),
            'booked_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Pending, 'booked_at' => null]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Confirmed, 'booked_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => ['user_id' => $user->id]);
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn () => ['event_id' => $event->id]);
    }
}
