<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function index(DashboardService $dash)
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        return view('admin.dashboard', [
            'event' => $event,
            'stats' => $dash->stats($event),
            'charts' => $dash->charts($event),
            'recent' => $event->bookings()->latest()->limit(6)->get(),
        ]);
    }
}
