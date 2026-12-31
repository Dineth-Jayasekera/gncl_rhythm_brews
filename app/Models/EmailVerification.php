<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerification extends Model
{
    protected $fillable = ['email', 'code_hash', 'attempts', 'max_attempts', 'expires_at', 'last_sent_at', 'consumed_at', 'invalidated_at', 'ip_address'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'consumed_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return ! $this->consumed_at && ! $this->invalidated_at
            && $this->expires_at->isFuture() && $this->attempts < $this->max_attempts;
    }
}
