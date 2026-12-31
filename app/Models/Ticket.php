<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $fillable = ['booking_id', 'ticket_category_id', 'table_id', 'ticket_number', 'holder_name', 'status'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(EventTable::class, 'table_id');
    }

    public function checkin(): HasOne
    {
        return $this->hasOne(TicketCheckin::class);
    }

    public function categoryLabel(): string
    {
        return $this->category?->name ?? ($this->table ? 'Table Ticket' : 'Ticket');
    }
}
