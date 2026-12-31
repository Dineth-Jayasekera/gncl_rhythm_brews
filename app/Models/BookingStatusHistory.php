<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStatusHistory extends Model
{
    protected $fillable = ['booking_id', 'from_status', 'to_status', 'note', 'admin_id'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
