<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\EventStatus;
use App\Enums\RecurrenceType;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Models\EventOccurrence;
use App\Models\Organisation;
use App\Models\User;
use App\Services\EventScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shared event management behaviour for the organiser and admin portals.
 *
 * Every query is anchored on the organisation the event belongs to, so an
 * organiser can only ever reach their own organisation's events. A super
 * admin may work across organisations and picks the organisation explicitly.
 */
trait ManagesEvents
{
    /**
     * The list of events visible to the signed in user.
     */
    public function index(Request $request): View
    {
        $events = $this->eventsQuery($request->user())
            ->with('organisation:id,name,slug')
            ->withCount(['occurrences', 'sessions', 'bookings'])
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $term = '%'.Str::lower(trim($request->string('search'))).'%';

                $query->where(function (Builder $query) use ($term) {
                    $query->whereRaw('lower(title) like ?', [$term])
                        ->orWhereRaw('lower(coalesce(city, \'\')) like ?', [$term])
                        ->orWhereRaw('lower(coalesce(venue, \'\')) like ?', [$term]);
                });
            })
            ->when($request->string('status')->toString() !== '', function (Builder $query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->string('recurrence')->toString() !== '', function (Builder $query) use ($request) {
                $query->where('recurrence_type', $request->string('recurrence')->toString());
            })
            ->when($request->filled('organisation'), function (Builder $query) use ($request) {
                $query->where('organisation_id', (int) $request->integer('organisation'));
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $stats = $this->eventStats($request->user());

        return view('events.index', [
            'events' => $events,
            'stats' => $stats,
            'organisations' => $this->availableOrganisations($request->user()),
            'portal' => $this->portal(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'recurrence' => $request->string('recurrence')->toString(),
                'organisation' => $request->string('organisation')->toString(),
            ],
        ]);
    }

    /**
     * Show the event builder.
     */
    public function create(Request $request): View
    {
        return view('events.create', [
            'event' => new Event([
                'currency' => 'USD',
                'timezone' => 'UTC',
                'max_per_order' => 10,
                'status' => EventStatus::Draft,
                'recurrence_type' => RecurrenceType::None,
                'start_date' => today()->addWeek(),
                'end_date' => today()->addWeek(),
            ]),
            'organisations' => $this->availableOrganisations($request->user()),
            'portal' => $this->portal(),
            'recurrenceTypes' => RecurrenceType::options(),
        ]);
    }

    /**
     * Store a new event and materialise its schedule.
     */
    public function store(EventRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $attributes = $request->eventAttributes();

        $event = new Event;
        $event->forceFill([
            ...$attributes,
            'organisation_id' => $this->resolveOrganisationId($actor, $request->input('organisation_id')),
            'created_by' => $actor->id,
            'status' => $request->input('status') === EventStatus::Published->value
                ? EventStatus::Published
                : EventStatus::Draft,
        ]);

        if ($event->status === EventStatus::Published) {
            $event->published_at = now();
        }

        $event->save();

        $this->scheduler()->sync($event);

        return redirect()
            ->route($this->routeName('show'), $event)
            ->with('status', $event->title.' has been created.');
    }

    /**
     * Show one event with its schedule and bookings.
     */
    public function show(Request $request, Event $event): View
    {
        $this->authorizeEvent($request->user(), $event);

        $event->load([
            'organisation:id,name,slug',
            'creator:id,name',
            'occurrences' => fn ($query) => $query->orderBy('date')->with(['sessions' => fn ($q) => $q->orderBy('sort_order')]),
        ]);

        $event->loadCount(['bookings']);

        return view('events.show', [
            'event' => $event,
            'portal' => $this->portal(),
            'recentBookings' => $event->bookings()
                ->with('user:id,name,email')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Show the event builder for an existing event.
     */
    public function edit(Request $request, Event $event): View
    {
        $this->authorizeEvent($request->user(), $event);

        return view('events.edit', [
            'event' => $event,
            'organisations' => $this->availableOrganisations($request->user()),
            'portal' => $this->portal(),
            'recurrenceTypes' => RecurrenceType::options(),
        ]);
    }

    /**
     * Update an event and rebuild its schedule.
     */
    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $event->fill($request->eventAttributes());

        if ($request->input('organisation_id')) {
            $event->organisation_id = $this->resolveOrganisationId($request->user(), $request->input('organisation_id'));
        }

        if ($request->input('status') === EventStatus::Published->value && $event->status !== EventStatus::Published) {
            $event->published_at = now();
        }

        $event->save();

        $this->scheduler()->sync($event);
        $this->scheduler()->syncStatus($event);

        return redirect()
            ->route($this->routeName('show'), $event)
            ->with('status', $event->title.' has been updated.');
    }

    /**
     * Publish or unpublish an event.
     */
    public function toggleStatus(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request->user(), $event);

        if ($event->status === EventStatus::Published) {
            $event->forceFill(['status' => EventStatus::Draft])->save();
            $message = $event->title.' is now a draft and is no longer visible to customers.';
        } else {
            $event->forceFill([
                'status' => EventStatus::Published,
                'published_at' => $event->published_at ?? now(),
            ])->save();
            $message = $event->title.' is now published and visible to customers.';
        }

        $this->scheduler()->syncStatus($event);

        return back()->with('status', $message);
    }

    /**
     * Delete an event and its schedule.
     */
    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $title = $event->title;
        $event->delete();

        return redirect()
            ->route($this->routeName('index'))
            ->with('status', $title.' has been deleted.');
    }

    /**
     * Add a single date to an event.
     */
    public function storeOccurrence(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request->user(), $event);

        $data = $request->validate([
            'date' => ['required', 'date'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $event->occurrences()->updateOrCreate(
            ['date' => $data['date']],
            [
                'status' => 'scheduled',
                'source' => 'manual',
                'capacity' => $data['capacity'] ?? null,
                'notes' => $data['notes'] ?? null,
            ],
        );

        $this->scheduler()->sync($event);

        return back()->with('status', 'The date has been added to the schedule.');
    }

    /**
     * Remove a date from an event.
     */
    public function destroyOccurrence(Request $request, Event $event, EventOccurrence $occurrence): RedirectResponse
    {
        $this->authorizeEvent($request->user(), $event);

        abort_unless($occurrence->event_id === $event->id, Response::HTTP_NOT_FOUND);

        if ($occurrence->bookings()->holding()->exists()) {
            return back()->with('error', 'This date has bookings on it and cannot be removed.');
        }

        $occurrence->delete();

        return back()->with('status', 'The date has been removed from the schedule.');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------ */

    /**
     * The scheduler used to materialise occurrences.
     */
    protected function scheduler(): EventScheduleService
    {
        return app(EventScheduleService::class);
    }

    /**
     * The portal this controller belongs to, used to pick the view prefix.
     */
    abstract protected function portal(): string;

    /**
     * The route name prefix, e.g. "organiser.events".
     */
    abstract protected function routeName(string $action): string;

    /**
     * The events the signed in user may manage.
     *
     * @return Builder<Event>
     */
    protected function eventsQuery(User $actor): Builder
    {
        $query = Event::query();

        if ($actor->isSuperAdmin()) {
            return $query;
        }

        return $query->where('organisation_id', $actor->organisation_id ?? 0);
    }

    /**
     * Numbers shown above the event list.
     *
     * @return array<string, int>
     */
    protected function eventStats(User $actor): array
    {
        $base = $this->eventsQuery($actor);

        return [
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('status', EventStatus::Published->value)->count(),
            'drafts' => (clone $base)->where('status', EventStatus::Draft->value)->count(),
            'upcoming' => (clone $base)->published()->withFutureOccurrences()->count(),
        ];
    }

    /**
     * The organisations the user may attach an event to.
     *
     * @return Collection<int, Organisation>
     */
    protected function availableOrganisations(User $actor)
    {
        if ($actor->isSuperAdmin()) {
            return Organisation::query()->orderBy('name')->get(['id', 'name']);
        }

        return $actor->organisation ? collect([$actor->organisation]) : collect();
    }

    /**
     * Work out which organisation an event belongs to.
     */
    protected function resolveOrganisationId(User $actor, mixed $requested): int
    {
        if (! $actor->isSuperAdmin()) {
            return $actor->organisation_id ?? 0;
        }

        $organisationId = (int) $requested;

        return Organisation::query()->whereKey($organisationId)->exists() ? $organisationId : 0;
    }

    /**
     * Abort with 403 when the signed in user may not manage the event.
     */
    protected function authorizeEvent(User $actor, Event $event): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        abort_unless(
            $event->organisation_id === $actor->organisation_id,
            Response::HTTP_FORBIDDEN,
        );
    }
}
