<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'reference', 'event_id', 'customer_name', 'customer_email', 'customer_mobile', 'booking_type',
        'table_id', 'active_table_id', 'quantity', 'total_amount', 'amount_paid', 'status', 'payment_status',
        'inventory_released', 'special_requirements', 'attendees', 'admin_notes', 'rejection_reason',
        'cancellation_reason', 'approved_at', 'rejected_at', 'cancelled_at', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2', 'amount_paid' => 'decimal:2', 'attendees' => 'array',
            'inventory_released' => 'boolean',
            'approved_at' => 'datetime', 'rejected_at' => 'datetime', 'cancelled_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(EventTable::class, 'table_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->latest('id');
    }

    /** Bookings that still consume ticket/table inventory. */
    public function scopeHoldingInventory(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->whereIn('status', ['pending', 'approved'])
                ->orWhere(fn ($c) => $c->where('status', 'cancelled')->where('inventory_released', false));
        });
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->amount_paid);
    }
}
