<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Support\ActivityLogger;
use App\Support\ServiceException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketCategoryController extends Controller
{
    public function index()
    {
        $event = Event::current();
        $categories = $event->ticketCategories()->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.categories.index', compact('event', 'categories'));
    }

    private function rules(Event $event, ?TicketCategory $c = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('ticket_categories')->where('event_id', $event->id)->ignore($c?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function store(Request $request)
    {
        $event = Event::current();
        $d = $request->validate($this->rules($event));
        $cat = $event->ticketCategories()->create($d + ['is_active' => $request->boolean('is_active'), 'sort_order' => $d['sort_order'] ?? 0]);
        ActivityLogger::log('category_created', $cat, $cat->name);

        return back()->with('success', 'Ticket category created.');
    }

    public function update(Request $request, TicketCategory $category)
    {
        abort_unless($category->event_id === Event::current()->id, 404);
        $d = $request->validate($this->rules($category->event, $category));

        if ($d['quantity'] < $category->soldCount()) {
            throw new ServiceException("Quantity cannot be lower than the {$category->soldCount()} tickets already booked.", 422);
        }

        $category->update($d + ['is_active' => $request->boolean('is_active'), 'sort_order' => $d['sort_order'] ?? 0]);
        ActivityLogger::log('category_updated', $category, $category->name);

        return back()->with('success', 'Ticket category updated.');
    }

    public function destroy(TicketCategory $category)
    {
        abort_unless($category->event_id === Event::current()->id, 404);
        if ($category->bookingItems()->exists()) {
            throw new ServiceException('This category is used by existing bookings and cannot be deleted. Disable it instead.', 409);
        }
        ActivityLogger::log('category_deleted', $category, $category->name);
        $category->delete();

        return back()->with('success', 'Ticket category deleted.');
    }
}
