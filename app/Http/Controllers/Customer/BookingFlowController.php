<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Event;
use App\Services\BookingService;
use App\Services\TableReservationService;
use Illuminate\Http\Request;

class BookingFlowController extends Controller
{
    public function page()
    {
        $event = Event::current();
        abort_unless($event, 503);

        return view('customer.book', ['event' => $event]);
    }

    /** Polled by the browser to keep availability and the seating plan live. */
    public function state(Request $request, TableReservationService $tables)
    {
        $event = Event::current();
        abort_unless($event, 503);
        $plan = $event->activeSeatingPlan;

        return response()->json([
            'closed_reason' => $event->bookingClosedReason(),
            'verified_email' => $request->session()->get('verified_email'),
            'currency' => $event->currency,
            'max_tickets' => (int) $event->max_tickets_per_customer,
            'collect_attendees' => (bool) $event->setting('collect_attendee_details'),
            'categories' => $event->ticketCategories()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get()
                ->map(fn ($c) => [
                    'id' => $c->id, 'name' => $c->name, 'description' => $c->description,
                    'price' => (float) $c->price, 'available' => $c->availableCount(),
                ])->all(),
            'plan_image' => $plan?->imageUrl(),
            'tables' => $plan ? $tables->snapshot($event) : [],
            'server_time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function reference(Request $request)
    {
        $ref = $request->session()->get('pending_reference') ?? BookingService::newReference();
        $request->session()->put('pending_reference', $ref);

        return response()->json(['reference' => $ref]);
    }

    public function store(StoreBookingRequest $request, BookingService $service)
    {
        $event = Event::current();
        abort_unless($event, 503);

        $booking = $service->create(
            $event,
            $request->session()->get('verified_email'),
            $request->validated() + ['reference' => $request->session()->get('pending_reference')],
            $request->ip(),
        );

        $request->session()->forget('pending_reference');

        return response()->json([
            'message' => 'Your booking request has been submitted successfully. Your booking is subject to administrator approval. You will receive an email notification once your booking has been reviewed.',
            'reference' => $booking->reference,
            'total' => $event->money($booking->total_amount),
        ], 201);
    }
}
