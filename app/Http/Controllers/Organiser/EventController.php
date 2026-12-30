<?php

namespace App\Http\Controllers\Organiser;

use App\Http\Controllers\Concerns\ManagesEvents;
use App\Http\Controllers\Controller;
use App\Models\Event;

/**
 * Event management for organisers.
 *
 * An organiser only ever sees and manages the events of the organisation
 * they belong to.
 */
class EventController extends Controller
{
    use ManagesEvents;

    protected function portal(): string
    {
        return 'organiser';
    }

    protected function routeName(string $action): string
    {
        return "organiser.events.{$action}";
    }
}
