<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Str;

class TicketGenerationService
{
    /** Creates one ticket per seat. Must run inside the approval transaction. */
    public function generate(Booking $booking, array $tableIds = []): void
    {
        if ($booking->tickets()->exists()) {
            return;
        }

        $booking->loadMissing('items', 'table');

        if ($booking->booking_type === 'table') {
            $attendees = array_values($booking->attendees ?? []);
            $categories = $booking->event->ticketCategories()->where('is_active', true)->get();
            $categoryId = $categories->count() === 1 ? $categories->first()->id : null;
            for ($i = 0; $i < $booking->quantity; $i++) {
                $name = trim($attendees[$i]['name'] ?? '') ?: $booking->customer_name;
                $this->make($booking, $categoryId, $booking->table_id, $name);
            }

            return;
        }

        foreach ($booking->items as $item) {
            for ($i = 0; $i < $item->quantity; $i++) {
                $this->make($booking, $item->ticket_category_id, array_shift($tableIds), $booking->customer_name);
            }
        }
    }

    private function make(Booking $booking, ?int $categoryId, ?int $tableId, string $holder): Ticket
    {
        do {
            $number = config('ticketing.ticket_prefix') . '-' . strtoupper(Str::random(10));
        } while (Ticket::where('ticket_number', $number)->exists());

        return Ticket::create([
            'booking_id' => $booking->id,
            'ticket_category_id' => $categoryId,
            'table_id' => $tableId,
            'ticket_number' => $number,
            'holder_name' => $holder,
            'status' => 'valid',
        ]);
    }

    public function qrDataUri(Ticket $ticket): string
    {
        $builder = new Builder(
            writer: new PngWriter,
            data: route('admin.checkin', ['code' => $ticket->ticket_number]),
            size: (int) config('ticketing.qr_size'),
            margin: 4,
        );

        return $builder->build()->getDataUri();
    }

    public function pdf(Booking $booking): string
    {
        $booking->load('event', 'table', 'tickets.category', 'tickets.table');
        $tickets = $booking->tickets->where('status', 'valid')->values();
        $qr = $tickets->mapWithKeys(fn(Ticket $t) => [$t->id => $this->qrDataUri($t)]);

        return Pdf::loadView('tickets.pdf', ['booking' => $booking, 'event' => $booking->event, 'tickets' => $tickets, 'qr' => $qr])
            ->setPaper('a4')
            ->output();
    }
}
