<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    protected $fillable = ['event_id', 'name', 'description', 'price', 'quantity', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /** Tickets currently held by pending/approved (or non-released cancelled) bookings. */
    public function soldCount(): int
    {
        $items = BookingItem::where('ticket_category_id', $this->id)
            ->whereHas('booking', fn($q) => $q->holdingInventory())
            ->with('booking')
            ->get();

        return (int) $items->sum(fn(BookingItem $item) => $item->booking?->booking_type === 'table'
            ? $item->booking->quantity
            : $item->quantity);
    }

    public function availableCount(): int
    {
        return max(0, $this->quantity - $this->soldCount());
    }
}
