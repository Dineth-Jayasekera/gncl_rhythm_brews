<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventSettingsRequest;
use App\Models\Event;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Storage;

class EventSettingsController extends Controller
{
    private const SETTING_KEYS = [
        'otp_expiry_minutes', 'otp_max_attempts', 'otp_resend_cooldown', 'payment_methods',
    ];

    private const SETTING_FLAGS = [
        'payment_required_before_approval', 'cancellation_release_inventory', 'collect_attendee_details', 'one_booking_per_email',
    ];

    public function edit()
    {
        return view('admin.settings.event', ['event' => Event::current()]);
    }

    public function update(EventSettingsRequest $request)
    {
        $event = Event::current();
        $data = $request->validated();

        $fields = collect($data)->except(['poster', ...self::SETTING_KEYS, ...self::SETTING_FLAGS])->all();
        $fields['bookings_enabled'] = $request->boolean('bookings_enabled');

        if ($request->hasFile('poster')) {
            if ($event->poster_path) {
                Storage::disk('public')->delete($event->poster_path);
            }
            $fields['poster_path'] = $request->file('poster')->store('posters', 'public');
        }

        $event->update($fields);

        foreach (self::SETTING_KEYS as $k) {
            $event->setSetting($k, $data[$k]);
        }
        foreach (self::SETTING_FLAGS as $k) {
            $event->setSetting($k, $request->boolean($k) ? 1 : 0);
        }

        ActivityLogger::log('event_updated', $event, 'Event configuration updated');

        return back()->with('success', 'Event configuration saved.');
    }
}
