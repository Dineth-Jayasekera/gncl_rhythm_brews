<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EventSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'platform_name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'poster' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'event_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'venue' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:300'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'booking_opens_at' => ['nullable', 'date'],
            'booking_closes_at' => ['nullable', 'date', 'after_or_equal:booking_opens_at'],
            'currency' => ['required', 'string', 'max:8'],
            'terms' => ['nullable', 'string', 'max:20000'],
            'booking_instructions' => ['nullable', 'string', 'max:10000'],
            'max_tickets_per_customer' => ['required', 'integer', 'min:1', 'max:1000'],
            'bookings_enabled' => ['sometimes', 'boolean'],
            'otp_expiry_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'otp_max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'otp_resend_cooldown' => ['required', 'integer', 'min:10', 'max:600'],
            'payment_required_before_approval' => ['sometimes', 'boolean'],
            'cancellation_release_inventory' => ['sometimes', 'boolean'],
            'collect_attendee_details' => ['sometimes', 'boolean'],
            'one_booking_per_email' => ['sometimes', 'boolean'],
            'payment_methods' => ['required', 'string', 'max:1000'],
        ];
    }
}
