<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class RaffleDisplayController extends Controller
{
    private function stateKey(Event $event): string
    {
        return 'raffle.event_'.$event->id;
    }

    public function index(): View
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        return view('raffle.display', compact('event'));
    }

    public function state(): JsonResponse
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        $state = Cache::get($this->stateKey($event), [
            'started' => false,
            'scope' => 'all',
            'drawn_ids' => [],
            'latest_ticket_id' => null,
        ]);

        $drawnIds = array_values(array_unique(array_map('intval', $state['drawn_ids'] ?? [])));
        $latestTicket = ! empty($state['latest_ticket_id'])
            ? Ticket::with(['booking', 'category', 'table'])->find((int) $state['latest_ticket_id'])
            : null;

        $latest = $latestTicket ? [
            'ticket_number' => $latestTicket->ticket_number,
            'holder_name' => $latestTicket->holder_name,
            'category' => $latestTicket->categoryLabel(),
        ] : null;

        return response()->json([
            'started' => (bool) ($state['started'] ?? false),
            'scope' => $state['scope'] ?? 'all',
            'drawn' => count($drawnIds),
            'latest' => $latest,
        ]);
    }
}
