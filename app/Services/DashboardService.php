<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Event;
use App\Models\EventTable;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function stats(Event $event): array
    {
        $bookings = Booking::where('event_id', $event->id);
        $count = fn(string $s) => (clone $bookings)->where('status', $s)->count();

        $totalCapacity = (int) $event->ticketCategories()->where('is_active', true)->sum('quantity');
        $sold = (int) BookingItem::whereNotNull('ticket_category_id')
            ->whereHas('booking', fn($q) => $q->where('event_id', $event->id)->where('booking_type', 'individual')->holdingInventory())->sum('quantity');
        $tableTickets = (int) (clone $bookings)->where('booking_type', 'table')->holdingInventory()->sum('quantity');

        $heldTables = Booking::where('event_id', $event->id)->whereNotNull('active_table_id')->pluck('active_table_id');
        $enabledTables = EventTable::where('event_id', $event->id)->where('is_enabled', true);

        return [
            'total' => (clone $bookings)->count(),
            'pending' => $count('pending'),
            'approved' => $count('approved'),
            'rejected' => $count('rejected'),
            'cancelled' => $count('cancelled'),
            'tickets_booked' => (clone $bookings)->holdingInventory()->sum('quantity'),
            'tickets_available' => max(0, $totalCapacity - $sold - $tableTickets),
            'tables_total' => EventTable::where('event_id', $event->id)->count(),
            'tables_available' => (clone $enabledTables)->whereNotIn('id', $heldTables)->count(),
            'tables_pending' => (clone $bookings)->where('booking_type', 'table')->where('status', 'pending')->count(),
            'tables_approved' => (clone $bookings)->where('booking_type', 'table')->where('status', 'approved')->count(),
            'revenue_expected' => (float) (clone $bookings)->whereIn('status', ['pending', 'approved'])->sum('total_amount'),
            'revenue_confirmed' => (float) Payment::whereHas('booking', fn($q) => $q->where('event_id', $event->id))->sum('amount'),
            'table_tickets' => $tableTickets,
        ];
    }

    public function charts(Event $event, int $days = 14): array
    {
        $start = Carbon::today()->subDays($days - 1);
        $labels = collect(range(0, $days - 1))->map(fn($i) => $start->copy()->addDays($i));

        $byDay = Booking::where('event_id', $event->id)->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd');
        $revByDay = Payment::whereHas('booking', fn($q) => $q->where('event_id', $event->id))
            ->where('paid_at', '>=', $start->toDateString())
            ->selectRaw('paid_at d, SUM(amount) s')->groupBy('d')->pluck('s', 'd');

        $type = Booking::where('event_id', $event->id)->whereIn('status', ['pending', 'approved'])
            ->selectRaw('booking_type t, COUNT(*) c')->groupBy('t')->pluck('c', 't');
        $status = Booking::where('event_id', $event->id)->selectRaw('status s, COUNT(*) c')->groupBy('s')->pluck('c', 's');

        $stats = $this->stats($event);

        return [
            'labels' => $labels->map->format('d M')->all(),
            'bookings_by_day' => $labels->map(fn($d) => (int) ($byDay[$d->toDateString()] ?? 0))->all(),
            'revenue_by_day' => $labels->map(fn($d) => (float) ($revByDay[$d->toDateString()] ?? 0))->all(),
            'type' => [(int) ($type['individual'] ?? 0), (int) ($type['table'] ?? 0)],
            'status' => collect(['pending', 'approved', 'rejected', 'cancelled'])->map(fn($s) => (int) ($status[$s] ?? 0))->all(),
            'revenue' => [$stats['revenue_expected'], $stats['revenue_confirmed']],
        ];
    }
}
