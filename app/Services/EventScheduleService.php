<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RecurrenceType;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\EventSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns an event's recurrence rule into concrete dates and time slots.
 *
 * The event stores the rule (type, interval, weekdays, end date, count). This
 * service materialises that rule into `event_occurrences` rows, and copies the
 * event's session template onto every date that is still open for booking.
 */
class EventScheduleService
{
    /**
     * The largest number of dates a single event may generate.
     */
    public const MAX_OCCURRENCES = 200;

    /**
     * Compute every date the event runs on, according to its recurrence rule.
     *
     * @return list<Carbon>
     */
    public function datesFor(Event $event): array
    {
        $start = $event->start_date?->copy();

        if (! $start) {
            return [];
        }

        return match ($event->recurrence_type) {
            RecurrenceType::None => $this->oneOffDates($event, $start),
            RecurrenceType::Weekly => $this->weeklyDates($event, $start),
            RecurrenceType::Monthly => $this->monthlyDates($event, $start),
            RecurrenceType::Custom => $this->customDates($event, $start),
        };
    }

    /**
     * A one-off event runs on a single date, or on every date of a range.
     *
     * @return list<Carbon>
     */
    private function oneOffDates(Event $event, Carbon $start): array
    {
        $end = $event->end_date?->copy();

        if (! $end || $end->lt($start)) {
            return [$start];
        }

        $dates = [];

        for ($date = $start->copy(); $date->lte($end) && count($dates) < self::MAX_OCCURRENCES; $date->addDay()) {
            $dates[] = $date->copy();
        }

        return $dates;
    }

    /**
     * Weekly and biweekly events run on the selected weekdays.
     *
     * @return list<Carbon>
     */
    private function weeklyDates(Event $event, Carbon $start): array
    {
        $weekdays = $this->normaliseWeekdays($event->recurrence_days, $start);
        $interval = max(1, (int) $event->recurrence_interval);
        $dates = [];

        // Walk the weeks in blocks of $interval weeks, starting from the week
        // the event begins in.
        $weekStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $block = 0;

        while (count($dates) < self::MAX_OCCURRENCES) {
            foreach ($weekdays as $weekday) {
                $candidate = $weekStart->copy()
                    ->addWeeks($block * $interval)
                    ->addDays($weekday - Carbon::MONDAY);

                // Skip dates before the event starts.
                if ($candidate->lt($start)) {
                    continue;
                }

                if ($event->recurrence_end_date && $candidate->gt($event->recurrence_end_date)) {
                    return $dates;
                }

                $dates[] = $candidate->copy();

                if ($event->recurrence_count && count($dates) >= $event->recurrence_count) {
                    return $dates;
                }
            }

            $block++;

            // Guard against an unbounded rule generating dates forever.
            if ($block > self::MAX_OCCURRENCES) {
                break;
            }
        }

        return $dates;
    }

    /**
     * Monthly events run on the same day of the month.
     *
     * Months without that day are clamped to their last day.
     *
     * @return list<Carbon>
     */
    private function monthlyDates(Event $event, Carbon $start): array
    {
        $interval = max(1, (int) $event->recurrence_interval);
        $day = $start->day;
        $dates = [];
        $cursor = $start->copy()->startOfMonth();

        while (count($dates) < self::MAX_OCCURRENCES) {
            $candidate = $cursor->copy()->day(min($day, $cursor->daysInMonth));

            if ($candidate->lt($start)) {
                $cursor->addMonths($interval);

                continue;
            }

            if ($event->recurrence_end_date && $candidate->gt($event->recurrence_end_date)) {
                break;
            }

            $dates[] = $candidate->copy();

            if ($event->recurrence_count && count($dates) >= $event->recurrence_count) {
                break;
            }

            $cursor->addMonths($interval);
        }

        return $dates;
    }

    /**
     * Custom events repeat every N days.
     *
     * @return list<Carbon>
     */
    private function customDates(Event $event, Carbon $start): array
    {
        $interval = max(1, (int) $event->recurrence_interval);
        $dates = [];
        $cursor = $start->copy();

        while (count($dates) < self::MAX_OCCURRENCES) {
            if ($event->recurrence_end_date && $cursor->gt($event->recurrence_end_date)) {
                break;
            }

            $dates[] = $cursor->copy();

            if ($event->recurrence_count && count($dates) >= $event->recurrence_count) {
                break;
            }

            $cursor->addDays($interval);
        }

        return $dates;
    }

    /**
     * Normalise the stored weekday list into ISO weekday numbers (1 = Monday,
     * 7 = Sunday).
     *
     * @param  array<int|string>|null  $days
     * @return list<int>
     */
    private function normaliseWeekdays(?array $days, Carbon $start): array
    {
        $weekdays = collect($days ?? [])
            ->map(fn ($day) => (int) $day)
            ->filter(fn (int $day) => $day >= 1 && $day <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();

        // Default to the weekday the event starts on.
        return $weekdays ?: [$start->dayOfWeekIso];
    }

    /**
     * Rebuild the occurrences and sessions of an event from its rule.
     *
     * Dates that already carry bookings are left untouched so confirmed
     * tickets are never invalidated by a schedule change.
     *
     * @return Collection<int, EventOccurrence>
     */
    public function sync(Event $event): Collection
    {
        $dates = $this->datesFor($event);

        $keep = $event->occurrences()
            ->whereIn('date', array_map(fn (Carbon $date) => $date->toDateString(), $dates))
            ->get()
            ->keyBy(fn (EventOccurrence $occurrence) => $occurrence->date->toDateString());

        $protected = $keep->filter(fn (EventOccurrence $occurrence) => $occurrence->bookings()->holding()->exists())
            ->keys();

        // Remove dates that no longer belong to the rule, as long as nothing
        // has been booked on them. Manually added dates are never removed.
        $stale = $event->occurrences()
            ->where('source', 'rule')
            ->whereNotIn('date', array_map(fn (Carbon $date) => $date->toDateString(), $dates))
            ->whereDoesntHave('bookings', fn ($query) => $query->holding())
            ->get();

        $stale->each->delete();

        $occurrences = collect();

        foreach ($dates as $date) {
            $key = $date->toDateString();

            if ($protected->contains($key)) {
                $occurrences->push($keep[$key]);

                continue;
            }

            $occurrence = $keep->get($key) ?? new EventOccurrence([
                'event_id' => $event->id,
                'date' => $date,
            ]);

            $occurrence->event_id = $event->id;
            $occurrence->date = $date;
            $occurrence->status = $occurrence->status ?: 'scheduled';
            $occurrence->save();

            $this->syncSessionsFor($event, $occurrence);

            $occurrences->push($occurrence);
        }

        // Manually added dates keep their own sessions, but pick up the
        // current template so they stay consistent with the rest.
        $event->occurrences()
            ->where('source', 'manual')
            ->whereDoesntHave('bookings', fn ($query) => $query->holding())
            ->get()
            ->each(fn (EventOccurrence $occurrence) => $this->syncSessionsFor($event, $occurrence));

        return $occurrences;
    }

    /**
     * Copy the event's session template onto one date.
     *
     * Sessions that already have bookings keep their identity so a ticket
     * stays attached to the same session.
     */
    private function syncSessionsFor(Event $event, EventOccurrence $occurrence): void
    {
        $template = $event->sessionTemplate();
        $existing = $occurrence->sessions()->orderBy('sort_order')->get();

        // Drop template sessions that no longer exist and have no bookings.
        $existing->reject(fn (EventSession $session) => $session->bookings()->holding()->exists())
            ->each(function (EventSession $session) use ($template) {
                if (! collect($template)->contains(fn (array $row) => $row['title'] === $session->title)) {
                    $session->delete();
                }
            });

        foreach (collect($template)->values() as $index => $row) {
            $session = $existing->firstWhere('title', $row['title']);

            $payload = [
                'event_id' => $event->id,
                'event_occurrence_id' => $occurrence->id,
                'title' => $row['title'],
                'description' => $row['description'] ?? null,
                'starts_at' => $row['starts_at'],
                'ends_at' => $row['ends_at'],
                'price_cents' => (int) ($row['price_cents'] ?? 0),
                'capacity' => $row['capacity'] ?? null,
                'sort_order' => $index,
            ];

            if ($session) {
                $session->fill($payload)->save();

                continue;
            }

            EventSession::query()->create($payload);
        }
    }

    /**
     * Mark every date of a cancelled or completed event accordingly.
     */
    public function syncStatus(Event $event): void
    {
        $status = match ($event->status) {
            EventStatus::Cancelled => 'cancelled',
            EventStatus::Completed => 'completed',
            default => 'scheduled',
        };

        $event->occurrences()
            ->where('status', '!=', $status)
            ->whereDoesntHave('bookings', fn ($query) => $query->holding())
            ->update(['status' => $status]);
    }
}
