<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Services\BookingService;
use App\Services\TableReservationService;
use App\Services\TicketGenerationService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    private function filtered(Request $request)
    {
        $event = Event::current();
        $q = Booking::with('table')->where('event_id', $event->id);

        $q->when($request->filled('status'), fn ($x) => $x->where('status', $request->status))
            ->when($request->filled('type'), fn ($x) => $x->where('booking_type', $request->type))
            ->when($request->filled('payment'), fn ($x) => $x->where('payment_status', $request->payment))
            ->when($request->filled('email'), fn ($x) => $x->where('customer_email', 'like', '%'.$request->email.'%'))
            ->when($request->filled('reference'), fn ($x) => $x->where('reference', 'like', '%'.strtoupper(trim($request->reference)).'%'))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to));

        return $q->latest('id');
    }

    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return view('admin.bookings.index', [
            'event' => Event::current(),
            'bookings' => $this->filtered($request)->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Booking $booking, TableReservationService $reservations)
    {
        $booking->load('event', 'items', 'table', 'payments.recorder', 'tickets.category', 'tickets.table', 'tickets.checkin', 'histories.admin');

        return view('admin.bookings.show', [
            'booking' => $booking, 'event' => $booking->event, 'methods' => $booking->event->paymentMethods(),
                        'assignable' => $booking->status === 'pending' && $booking->booking_type === 'individual'
                            ? collect($reservations->snapshot($booking->event))->filter(fn ($t) => in_array($t['status'], ['available', 'partial'], true))
                                ->map(fn ($t) => $t + ['free' => $t['capacity'] - $t['seats_taken']])->values()
                            : collect(),
        ]);
    }

    public function approve(Request $request, Booking $booking, BookingService $svc)
    {
        $d = $request->validate(['seats' => ['nullable', 'array'], 'seats.*' => ['nullable', 'integer', 'min:0', 'max:1000']]);
        $svc->approve($booking, Auth::guard('admin')->user(), $d['seats'] ?? []);
        ActivityLogger::log('booking_approved', $booking, $booking->reference);

        return back()->with('success', "Booking {$booking->reference} approved and tickets issued.");
    }

    public function reject(Request $request, Booking $booking, BookingService $svc)
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $svc->reject($booking, Auth::guard('admin')->user(), $d['reason']);
        ActivityLogger::log('booking_rejected', $booking, $booking->reference.': '.$d['reason']);

        return back()->with('success', "Booking {$booking->reference} rejected and inventory released.");
    }

    public function cancel(Request $request, Booking $booking, BookingService $svc)
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $svc->cancel($booking, Auth::guard('admin')->user(), $d['reason']);
        ActivityLogger::log('booking_cancelled', $booking, $booking->reference.': '.$d['reason']);

        return back()->with('success', "Booking {$booking->reference} cancelled.");
    }

    public function notes(Request $request, Booking $booking)
    {
        $d = $request->validate(['admin_notes' => ['nullable', 'string', 'max:5000']]);
        $booking->update($d);
        ActivityLogger::log('booking_notes_updated', $booking, $booking->reference);

        return back()->with('success', 'Notes saved.');
    }

    public function tickets(Booking $booking, TicketGenerationService $tickets)
    {
        abort_unless($booking->status === 'approved', 404);
        ActivityLogger::log('tickets_downloaded', $booking, $booking->reference);

        return response($tickets->pdf($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="tickets-'.$booking->reference.'.pdf"',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $q = $this->filtered($request);
        ActivityLogger::log('bookings_exported');

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Name', 'Email', 'Mobile', 'Type', 'Quantity', 'Table', 'Total', 'Paid', 'Status', 'Payment', 'Created']);
            $q->chunkById(500, function ($rows) use ($out) {
                foreach ($rows as $b) {
                    // Prefix formula characters to prevent CSV injection
                    $safe = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v;
                    fputcsv($out, [$b->reference, $safe($b->customer_name), $b->customer_email, $safe($b->customer_mobile), $b->booking_type,
                        $b->quantity, $b->table?->name, $b->total_amount, $b->amount_paid, $b->status, $b->payment_status, $b->created_at]);
                }
            });
            fclose($out);
        }, 'bookings-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }
}
