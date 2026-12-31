<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTable extends Model
{
    protected $table = 'tables';

    protected $fillable = [
        'event_id', 'seating_plan_id', 'name', 'capacity', 'price',
        'x_percent', 'y_percent', 'width_percent', 'height_percent', 'shape', 'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'is_enabled' => 'boolean',
            'x_percent' => 'float', 'y_percent' => 'float', 'width_percent' => 'float', 'height_percent' => 'float',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function seatingPlan(): BelongsTo
    {
        return $this->belongsTo(SeatingPlan::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'table_id');
    }

    /** The single booking currently holding this table, if any. */
    public function activeBooking()
    {
        return $this->bookings()->where('active_table_id', $this->id)->first();
    }

    /** available | partial | pending | booked | disabled */
    public function statusFor(?Booking $active, int $seatsTaken = 0): string
    {
        if (! $this->is_enabled) {
            return 'disabled';
        }
        if (! $active) {
            if ($seatsTaken <= 0) {
                return 'available';
            }

            return $seatsTaken >= $this->capacity ? 'booked' : 'partial';
        }

        return $active->status === 'pending' ? 'pending' : 'booked';
    }
}
