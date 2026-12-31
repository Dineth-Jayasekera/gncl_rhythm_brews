<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TicketCheckinService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckinController extends Controller
{
    public function show(Request $request, TicketCheckinService $svc)
    {
        $code = trim((string) $request->query('code', ''));
        $ticket = $code !== '' ? $svc->find($code) : null;

        return view('admin.checkin.index', ['code' => $code, 'ticket' => $ticket, 'searched' => $code !== '']);
    }

    public function check(Request $request, TicketCheckinService $svc)
    {
        $d = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $ticket = $svc->find($d['code']);
        abort_unless($ticket, 404, 'Ticket not found.');

        $svc->checkIn($ticket, Auth::guard('admin')->user());
        ActivityLogger::log('ticket_checked_in', $ticket, $ticket->ticket_number);

        return redirect()->route('admin.checkin', ['code' => $ticket->ticket_number])->with('success', 'Check-in successful. Welcome!');
    }
}
