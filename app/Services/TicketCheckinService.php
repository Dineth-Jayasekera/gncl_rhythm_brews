<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Ticket;
use App\Models\TicketCheckin;
use App\Support\ServiceException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TicketCheckinService
{
    public function find(string $code): ?Ticket
    {
        return Ticket::with('booking.event', 'category', 'table', 'checkin.admin')
            ->where('ticket_number', strtoupper(trim($code)))->first();
    }

    public function checkIn(Ticket $ticket, Admin $admin): TicketCheckin
    {
        try {
            return DB::transaction(function () use ($ticket, $admin) {
                $t = Ticket::with('booking')->lockForUpdate()->findOrFail($ticket->id);

                if ($t->status !== 'valid' || $t->booking->status !== 'approved') {
                    throw new ServiceException('This ticket is not valid (booking cancelled or ticket voided).', 422);
                }
                if ($t->checkin()->exists()) {
                    throw new ServiceException('This ticket has already been checked in.', 409);
                }

                return TicketCheckin::create(['ticket_id' => $t->id, 'admin_id' => $admin->id, 'checked_in_at' => now()]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ServiceException('This ticket has already been checked in.', 409);
            }
            throw $e;
        }
    }
}
