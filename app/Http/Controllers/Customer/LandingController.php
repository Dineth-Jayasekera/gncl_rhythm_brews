<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;

class LandingController extends Controller
{
    public function index()
    {
        $event = Event::current();
        if (! $event) {
            return response()->view('customer.not-configured', [], 503);
        }

        $categories = $event->ticketCategories()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get();
        $tableRange = $event->tables()->where('is_enabled', true)->selectRaw('MIN(price) lo, MAX(price) hi, COUNT(*) n')->first();

        return view('customer.landing', [
            'event' => $event,
            'categories' => $categories,
            'tableRange' => $tableRange,
            'closedReason' => $event->bookingClosedReason(),
        ]);
    }
}
