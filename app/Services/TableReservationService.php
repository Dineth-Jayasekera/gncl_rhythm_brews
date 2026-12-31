<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Event;
use App\Models\EventTable;
use App\Models\Ticket;
use App\Support\ServiceException;

class TableReservationService
{
    /** Seats occupied by individual tickets assigned to each table: [table_id => count]. */
    public function seatsTaken(Event $event): array
    {
        return Ticket::query()->selectRaw('tickets.table_id, COUNT(*) AS n')
            ->join('bookings', 'bookings.id', '=', 'tickets.booking_id')
            ->where('bookings.event_id', $event->id)->where('bookings.booking_type', 'individual')
            ->where('tickets.status', 'valid')->whereNotNull('tickets.table_id')
            ->groupBy('tickets.table_id')->pluck('n', 'table_id')->map(fn ($n) => (int) $n)->all();
    }

    /**
     * Validates an admin seating assignment [table_id => seats] and returns one table id per ticket.
     * Must run inside a transaction; locks the tables.
     */
    public function allocate(Event $event, array $allocations, int $quantity): array
    {
        $allocations = array_filter(array_map('intval', $allocations), fn ($n) => $n > 0);
        if (! $allocations) {
            return [];
        }
        if (array_sum($allocations) > $quantity) {
            throw new ServiceException('You assigned more seats than the booking has tickets.', 422);
        }

        $taken = $this->seatsTaken($event);
        $ids = [];
        foreach ($allocations as $tableId => $seats) {
            $table = EventTable::where('event_id', $event->id)->lockForUpdate()->find($tableId);
            if (! $table || ! $table->is_enabled) {
                throw new ServiceException('A selected table is not available for seating.', 422);
            }
            if (Booking::where('active_table_id', $table->id)->exists()) {
                throw new ServiceException("Table {$table->name} is reserved as a whole table.", 409);
            }
            $free = $table->capacity - ($taken[$table->id] ?? 0);
            if ($seats > $free) {
                throw new ServiceException("Table {$table->name} only has {$free} free seat(s).", 409);
            }
            array_push($ids, ...array_fill(0, $seats, $table->id));
        }

        return $ids;
    }

    /** Live status of every table on the event, keyed for the customer-facing plan. */
    public function snapshot(Event $event): array
    {
        $active = Booking::where('event_id', $event->id)->whereNotNull('active_table_id')
            ->get(['id', 'active_table_id', 'status'])->keyBy('active_table_id');

        $taken = $this->seatsTaken($event);

        return $event->tables()->orderBy('name')->get()->map(function (EventTable $t) use ($active, $taken) {
            return [
                'seats_taken' => $taken[$t->id] ?? 0,
                'id' => $t->id,
                'name' => $t->name,
                'capacity' => $t->capacity,
                'price' => (float) $t->price,
                'x' => $t->x_percent, 'y' => $t->y_percent,
                'w' => $t->width_percent, 'h' => $t->height_percent,
                'shape' => $t->shape,
                'status' => $t->statusFor($active->get($t->id), $taken[$t->id] ?? 0),
            ];
        })->all();
    }

    /** Must be called inside a transaction; locks the table row. */
    public function lockAvailable(Event $event, int $tableId): EventTable
    {
        $table = EventTable::where('event_id', $event->id)->lockForUpdate()->find($tableId);

        if (! $table || ! $table->is_enabled) {
            throw new \App\Support\ServiceException('This table is not available for booking.', 409);
        }
        if (Booking::where('active_table_id', $table->id)->exists()) {
            throw new \App\Support\ServiceException('Sorry, this table has just been reserved by someone else. Please choose another table.', 409);
        }

        if (Ticket::where('table_id', $table->id)->where('status', 'valid')->exists()) {
            throw new ServiceException('This table already has guests seated and can no longer be booked as a whole table.', 409);
        }

        return $table;
    }

    public function release(Booking $booking): void
    {
        $booking->active_table_id = null;
        $booking->inventory_released = true;
    }
}
