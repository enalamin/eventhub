<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesEvents;
use App\Http\Controllers\Controller;

/**
 * Event management for administrators.
 *
 * A regular admin manages the events of their own organisation. A super
 * admin may work across every organisation and chooses which one an event
 * belongs to.
 */
class EventController extends Controller
{
    use ManagesEvents;

    protected function portal(): string
    {
        return 'admin';
    }

    protected function routeName(string $action): string
    {
        return "admin.events.{$action}";
    }
}
