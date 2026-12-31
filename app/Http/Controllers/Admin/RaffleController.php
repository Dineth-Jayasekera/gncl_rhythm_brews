<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RaffleController extends Controller
{
    private function sessionKey(Event $event): string
    {
        return 'raffle.event_' . $event->id;
    }

    private function eligibleTickets(Event $event, string $scope)
    {
        $tickets = Ticket::query()
            ->with(['booking', 'category', 'table', 'checkin'])
            ->where('status', 'valid')
            ->whereHas('booking', fn($query) => $query->where('event_id', $event->id));

        if ($scope === 'checked_in') {
            $tickets->has('checkin');
        }

        return $tickets;
    }

    public function index(Request $request): View
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        $raffleStarted = $request->session()->has($this->sessionKey($event));
        $state = $request->session()->get($this->sessionKey($event), [
            'scope' => 'all',
            'drawn_ids' => [],
        ]);
        $scope = in_array($state['scope'] ?? '', ['all', 'checked_in'], true)
            ? $state['scope']
            : 'all';
        $drawnIds = array_values(array_unique(array_map('intval', $state['drawn_ids'] ?? [])));

        $eligibleCount = $this->eligibleTickets($event, $scope)->count();
        $remainingCount = max(0, $eligibleCount - count(array_intersect($drawnIds, $this->eligibleTickets($event, $scope)->pluck('id')->all())));

        $winners = collect($drawnIds)
            ->reverse()
            ->map(fn(int $id) => $this->eligibleTickets($event, $scope)->find($id))
            ->filter()
            ->values();

        return view('admin.raffle.index', compact('event', 'scope', 'eligibleCount', 'remainingCount', 'winners', 'raffleStarted'));
    }

    public function start(Request $request): JsonResponse
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        $data = $request->validate([
            'scope' => ['required', 'in:all,checked_in'],
        ]);

        $request->session()->put($this->sessionKey($event), [
            'scope' => $data['scope'],
            'drawn_ids' => [],
        ]);
        ActivityLogger::log('raffle_started', null, $data['scope'] === 'checked_in' ? 'Checked-in tickets' : 'All tickets');

        return response()->json([
            'scope' => $data['scope'],
            'eligible' => $this->eligibleTickets($event, $data['scope'])->count(),
        ]);
    }

    public function draw(Request $request): JsonResponse
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        $key = $this->sessionKey($event);
        $state = $request->session()->get($key);
        if (! $state) {
            return response()->json(['message' => 'Start the raffle before drawing a ticket.'], 409);
        }

        $scope = in_array($state['scope'] ?? '', ['all', 'checked_in'], true)
            ? $state['scope']
            : 'all';
        $drawnIds = array_values(array_unique(array_map('intval', $state['drawn_ids'] ?? [])));

        $winner = $this->eligibleTickets($event, $scope)
            ->whereNotIn('id', $drawnIds)
            ->inRandomOrder()
            ->first();

        if (! $winner) {
            return response()->json(['message' => 'Every eligible ticket has already been drawn.'], 409);
        }

        $drawnIds[] = $winner->id;
        $request->session()->put($key, ['scope' => $scope, 'drawn_ids' => $drawnIds]);
        ActivityLogger::log('raffle_ticket_drawn', $winner, $winner->ticket_number);

        $eligibleCount = $this->eligibleTickets($event, $scope)->count();

        return response()->json([
            'ticket_number' => $winner->ticket_number,
            'holder_name' => $winner->holder_name,
            'category' => $winner->categoryLabel(),
            'drawn' => count($drawnIds),
            'remaining' => max(0, $eligibleCount - count($drawnIds)),
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $event = Event::current();
        abort_unless($event, 404, 'No event configured.');

        $key = $this->sessionKey($event);
        $state = $request->session()->get($key, ['scope' => 'all']);
        $scope = in_array($state['scope'] ?? '', ['all', 'checked_in'], true)
            ? $state['scope']
            : 'all';

        $request->session()->put($key, ['scope' => $scope, 'drawn_ids' => []]);
        ActivityLogger::log('raffle_reset', null, 'Raffle draw history cleared');

        return response()->json([
            'scope' => $scope,
            'eligible' => $this->eligibleTickets($event, $scope)->count(),
        ]);
    }
}
