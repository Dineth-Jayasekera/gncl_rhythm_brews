<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    public const SETTING_DEFAULTS = [
        'otp_expiry_minutes' => 5,
        'otp_max_attempts' => 5,
        'otp_resend_cooldown' => 60,
        'payment_required_before_approval' => 0,
        'cancellation_release_inventory' => 1,
        'collect_attendee_details' => 0,
        'one_booking_per_email' => 0,
        'payment_methods' => "Bank Transfer\nCash",
    ];

    protected $fillable = [
        'platform_name', 'title', 'description', 'poster_path', 'event_date', 'start_time', 'end_time',
        'venue', 'address', 'contact_phone', 'contact_email', 'booking_opens_at', 'booking_closes_at',
        'currency', 'terms', 'booking_instructions', 'max_tickets_per_customer', 'bookings_enabled', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'booking_opens_at' => 'datetime',
            'booking_closes_at' => 'datetime',
            'bookings_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    private ?array $settingsCache = null;

    private static ?Event $current = null;

    public static function current(): ?self
    {
        return self::$current ??= self::where('is_active', true)->orderBy('id')->first();
    }

    public static function forgetCurrent(): void
    {
        self::$current = null;
    }

    public function ticketCategories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(EventTable::class);
    }

    public function seatingPlans(): HasMany
    {
        return $this->hasMany(SeatingPlan::class);
    }

    public function activeSeatingPlan(): HasOne
    {
        return $this->hasOne(SeatingPlan::class)->where('is_active', true)->latestOfMany();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(EventSetting::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $this->settingsCache ??= $this->settings()->pluck('value', 'key')->all();

        return $this->settingsCache[$key] ?? $default ?? (self::SETTING_DEFAULTS[$key] ?? null);
    }

    public function setSetting(string $key, mixed $value): void
    {
        $this->settings()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        $this->settingsCache = null;
    }

    public function paymentMethods(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->setting('payment_methods')))));
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }

    public function money(float|string $amount): string
    {
        return $this->currency.' '.number_format((float) $amount, 2);
    }

    /** Returns null when bookings are open, otherwise the reason they are closed. */
    public function bookingClosedReason(): ?string
    {
        if (! $this->bookings_enabled) {
            return 'Online booking is currently disabled.';
        }
        if ($this->booking_opens_at && now()->lt($this->booking_opens_at)) {
            return 'Booking opens on '.$this->booking_opens_at->format('d M Y, h:i A').'.';
        }
        if ($this->booking_closes_at && now()->gt($this->booking_closes_at)) {
            return 'Booking has closed.';
        }

        return null;
    }
}
