<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\DashboardService;
use App\Services\TableReservationService;

class LandingController extends Controller
{
    public function index(DashboardService $dashboard, TableReservationService $tables)
    {
        $event = Event::current();
        if (! $event) {
            return response()->view('customer.not-configured', [], 503);
        }

        $categories = $event->ticketCategories()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get();
        $tableRange = $event->tables()->where('is_enabled', true)->selectRaw('MIN(price) lo, MAX(price) hi, COUNT(*) n')->first();
        $stats = $dashboard->stats($event);
        $availableTables = collect($tables->snapshot($event))->where('status', 'available')->count();

        return view('customer.landing', [
            'event' => $event,
            'categories' => $categories,
            'tableRange' => $tableRange,
            'availableTickets' => $stats['tickets_available'],
            'availableTables' => $availableTables,
            'closedReason' => $event->bookingClosedReason(),
        ]);
    }
}
