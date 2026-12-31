<?php

namespace App\Http\Controllers\Customer;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The customer event catalogue.
 *
 * Customers see every published event on the platform, from any organisation.
 */
class EventController extends Controller
{
    /**
     * Browse the published, upcoming events.
     */
    public function index(Request $request): View
    {
        $events = Event::query()
            ->published()
            ->with('organisation:id,name,slug')
            ->with([
                'occurrences' => fn ($query) => $query
                    ->whereDate('date', '>=', today())
                    ->orderBy('date'),
            ])
            ->withUpcomingCounts()
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $term = '%'.mb_strtolower(trim($request->string('search'))).'%';

                $query->where(function (Builder $query) use ($term) {
                    $query->whereRaw('lower(title) like ?', [$term])
                        ->orWhereRaw('lower(coalesce(summary, \'\')) like ?', [$term])
                        ->orWhereRaw('lower(coalesce(city, \'\')) like ?', [$term]);
                });
            })
            ->when($request->filled('organisation'), function (Builder $query) use ($request) {
                $query->where('organisation_id', (int) $request->integer('organisation'));
            })
            ->when($request->filled('date'), function (Builder $query) use ($request) {
                $date = $request->string('date')->toString();

                $query->whereHas('occurrences', function (Builder $query) use ($date) {
                    $query->whereDate('date', $date);
                });
            })
            ->whereHas('occurrences', fn (Builder $query) => $query->whereDate('date', '>=', today()))
            ->orderedByNextDate()
            ->paginate(9)
            ->withQueryString();

        return view('customer.events.index', [
            'events' => $events,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'organisation' => $request->string('organisation')->toString(),
                'date' => $request->string('date')->toString(),
            ],
            'organisations' => Organisation::query()
                ->whereHas('events', fn (Builder $query) => $query->published())
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Show one event with its dates and sessions.
     */
    public function show(Request $request, Event $event): View
    {
        abort_unless($event->status === EventStatus::Published, 404);

        $event->load([
            'organisation:id,name,slug,website',
            'occurrences' => fn ($query) => $query
                ->whereDate('date', '>=', today())
                ->where('status', 'scheduled')
                ->orderBy('date')
                ->with(['sessions' => fn ($q) => $q->orderBy('sort_order')->orderBy('starts_at')]),
        ]);

        return view('customer.events.show', [
            'event' => $event,
            'bookings' => $request->user()?->bookings()
                ->where('event_id', $event->id)
                ->get() ?? collect(),
        ]);
    }
}
