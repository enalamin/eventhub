<?php

namespace App\Http\Requests;

use App\Enums\RecurrenceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the event builder form.
 *
 * The same rules apply to creating and updating an event, so the organiser
 * and admin portals share one request class.
 */
class EventRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],

            'venue' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:64'],

            'recurrence_type' => ['required', Rule::enum(RecurrenceType::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:52'],
            'recurrence_days' => ['nullable', 'array'],
            'recurrence_days.*' => ['integer', 'between:1,7'],
            'recurrence_end_date' => ['nullable', 'date'],
            'recurrence_count' => ['nullable', 'integer', 'min:1', 'max:200'],

            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],

            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'currency' => ['required', 'string', 'size:3', 'in:USD,EUR,GBP,AUD,CAD,NZD,CHF,JPY,SGD,HKD,INR,ZAR'],
            'max_per_order' => ['nullable', 'integer', 'min:1', 'max:100'],

            'booking_opens_at' => ['nullable', 'date'],
            'booking_closes_at' => ['nullable', 'date', 'after:booking_opens_at'],

            'status' => ['nullable', 'in:draft,published'],

            'sessions' => ['nullable', 'array'],
            'sessions.*.title' => ['required', 'string', 'max:255'],
            'sessions.*.description' => ['nullable', 'string', 'max:1000'],
            'sessions.*.starts_at' => ['required', 'date_format:H:i'],
            'sessions.*.ends_at' => ['required', 'date_format:H:i'],
            'sessions.*.price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'sessions.*.capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * Make sure the recurrence rule is complete.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $type = RecurrenceType::tryFrom((string) $this->input('recurrence_type'));

            if (! $type) {
                return;
            }

            if ($type->isRecurring() && ! $this->input('recurrence_interval')) {
                $validator->errors()->add('recurrence_interval', 'Please set how often this event repeats.');
            }

            if ($type === RecurrenceType::Weekly && empty($this->input('recurrence_days'))) {
                $validator->errors()->add('recurrence_days', 'Please choose at least one weekday.');
            }

            if ($type->isRecurring()
                && ! $this->input('recurrence_end_date')
                && ! $this->input('recurrence_count')) {
                $validator->errors()->add('recurrence_count', 'Please set an end date or a number of dates for this event.');
            }

            // Each session must end after it starts.
            foreach ((array) $this->input('sessions', []) as $index => $session) {
                $starts = $session['starts_at'] ?? null;
                $ends = $session['ends_at'] ?? null;

                if (! $starts || ! $ends) {
                    continue;
                }

                if (strtotime((string) $ends) <= strtotime((string) $starts)) {
                    $validator->errors()->add(
                        "sessions.{$index}.ends_at",
                        'The session must end after it starts.',
                    );
                }
            }
        });
    }

    /**
     * The session template, ready to be stored on the event.
     *
     * @return list<array<string, mixed>>
     */
    public function sessionTemplate(): array
    {
        return collect($this->validated('sessions') ?? [])
            ->map(fn (array $row) => [
                'title' => trim($row['title']),
                'description' => $row['description'] ?? null,
                'starts_at' => $row['starts_at'],
                'ends_at' => $row['ends_at'],
                'price_cents' => (int) round(((float) ($row['price'] ?? 0)) * 100),
                'capacity' => filled($row['capacity'] ?? null) ? (int) $row['capacity'] : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The event attributes, ready to be filled on the model.
     *
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        $data = $this->validated();

        return [
            'title' => trim($data['title']),
            'summary' => $data['summary'] ?? null,
            'description' => $data['description'] ?? null,
            'venue' => $data['venue'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'timezone' => $data['timezone'] ?? 'UTC',
            'recurrence_type' => $data['recurrence_type'],
            'recurrence_interval' => $data['recurrence_interval'] ?? null,
            'recurrence_days' => $data['recurrence_days'] ?? null,
            'recurrence_end_date' => $data['recurrence_end_date'] ?? null,
            'recurrence_count' => $data['recurrence_count'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'price_cents' => (int) round(((float) ($data['price'] ?? 0)) * 100),
            'currency' => strtoupper($data['currency']),
            'max_per_order' => $data['max_per_order'] ?? 10,
            'booking_opens_at' => $data['booking_opens_at'] ?? null,
            'booking_closes_at' => $data['booking_closes_at'] ?? null,
            'session_template' => $this->sessionTemplate(),
        ];
    }
}
