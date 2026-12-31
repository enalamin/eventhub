<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * The public landing page.
 *
 * It shows the next published events so a visitor can find something to book
 * without having to guess the catalogue URL.
 */
class HomeController extends Controller
{
    /**
     * The number of events highlighted on the landing page.
     */
    private const PREVIEW_LIMIT = 6;

    public function index(): View
    {
        $events = Event::query()
            ->published()
            ->whereHas('occurrences', fn (Builder $query) => $query->whereDate('date', '>=', today()))
            ->with('organisation:id,name,slug')
            ->with([
                'occurrences' => fn ($query) => $query
                    ->whereDate('date', '>=', today())
                    ->orderBy('date'),
            ])
            ->withUpcomingCounts()
            ->orderedByNextDate()
            ->limit(self::PREVIEW_LIMIT)
            ->get();

        return view('welcome', compact('events'));
    }
}
