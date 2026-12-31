<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTable;
use App\Services\SeatingPlanService;
use App\Services\TableReservationService;
use App\Support\ActivityLogger;
use App\Support\ServiceException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function __construct(private SeatingPlanService $plans) {}

    public function index(TableReservationService $reservations)
    {
        $event = Event::current();

        return view('admin.tables.index', [
            'event' => $event,
            'plan' => $event->activeSeatingPlan,
            'tables' => $reservations->snapshot($event),
        ]);
    }

    public function uploadPlan(Request $request)
    {
        $request->validate(['plan' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'], 'name' => ['nullable', 'string', 'max:100']]);
        $plan = $this->plans->storeImage(Event::current(), $request->file('plan'), $request->input('name'));
        ActivityLogger::log('seating_plan_uploaded', $plan);

        return back()->with('success', 'Seating plan uploaded. You can now position your tables on it.');
    }

    private function rules(Event $event, ?EventTable $t = null): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('tables')->where('event_id', $event->id)->ignore($t?->id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'shape' => ['required', 'in:circle,rectangle'],
            'width_percent' => ['required', 'numeric', 'min:2', 'max:40'],
            'height_percent' => ['required', 'numeric', 'min:2', 'max:40'],
            'x_percent' => ['nullable', 'numeric', 'between:0,100'],
            'y_percent' => ['nullable', 'numeric', 'between:0,100'],
            'is_enabled' => ['required', 'boolean'],
        ];
    }

    private function payload(EventTable $t, TableReservationService $r): array
    {
        $active = $t->activeBooking();

        return $t->only(['id', 'name', 'capacity', 'price', 'shape', 'is_enabled']) + [
            'x' => $t->x_percent, 'y' => $t->y_percent, 'w' => $t->width_percent, 'h' => $t->height_percent,
            'price' => (float) $t->price, 'seats_taken' => $taken = $r->seatsTaken($t->event)[$t->id] ?? 0, 'status' => $t->statusFor($active, $taken),
        ];
    }

    public function store(Request $request, TableReservationService $r)
    {
        $event = Event::current();
        $d = $request->validate($this->rules($event));
        $table = $this->plans->createTable($event, $d + ['x_percent' => $d['x_percent'] ?? 5, 'y_percent' => $d['y_percent'] ?? 5]);
        ActivityLogger::log('table_created', $table, $table->name);

        return response()->json(['message' => 'Table added.', 'table' => $this->payload($table, $r)], 201);
    }

    public function update(Request $request, EventTable $table, TableReservationService $r)
    {
        abort_unless($table->event_id === Event::current()->id, 404);
        $d = $request->validate($this->rules($table->event, $table));

        if ($table->activeBooking()) {
            $locked = $d['capacity'] != $table->capacity || (float) $d['price'] != (float) $table->price || ! $d['is_enabled'];
            if ($locked) {
                throw new ServiceException('This table has an active booking; capacity, price and availability cannot be changed.', 409);
            }
        }

        $seated = $r->seatsTaken($table->event)[$table->id] ?? 0;
        if ($seated > 0 && ($d['capacity'] < $seated || ! $d['is_enabled'])) {
            throw new ServiceException("{$seated} guest(s) are seated at this table; capacity cannot go below that and the table cannot be disabled.", 409);
        }

        $this->plans->updateTable($table, $d);
        ActivityLogger::log('table_updated', $table, $table->name);

        return response()->json(['message' => 'Table updated.', 'table' => $this->payload($table->fresh(), $r)]);
    }

    public function destroy(EventTable $table)
    {
        abort_unless($table->event_id === Event::current()->id, 404);
        $this->plans->deleteTable($table);
        ActivityLogger::log('table_deleted', $table, $table->name);

        return response()->json(['message' => 'Table deleted.']);
    }

    public function layout(Request $request)
    {
        $d = $request->validate([
            'positions' => ['required', 'array', 'max:500'],
            'positions.*.id' => ['required', 'integer'],
            'positions.*.x_percent' => ['required', 'numeric', 'between:0,100'],
            'positions.*.y_percent' => ['required', 'numeric', 'between:0,100'],
        ]);

        $n = $this->plans->saveLayout(Event::current(), $d['positions']);
        ActivityLogger::log('table_layout_saved', null, "{$n} table positions saved");

        return response()->json(['message' => 'Layout saved.', 'updated' => $n]);
    }
}
