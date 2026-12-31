@extends('layouts.admin')
@section('title', 'Event settings')

@php
$v = fn ($k, $d = null) => old($k, $d);
$fmtDT = fn ($dt) => $dt ? $dt->format('Y-m-d\TH:i') : '';
$time = fn ($t) => $t ? substr($t, 0, 5) : '';
$flag = fn ($k) => old($k, $event->setting($k)) ? 'checked' : '';
@endphp

@section('content')
<form method="post" action="{{ route('admin.event.update') }}" enctype="multipart/form-data">
@csrf @method('PUT')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3"><div class="card-header">Event details</div><div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Platform / booking system name</label><input class="form-control" name="platform_name" value="{{ $v('platform_name', $event->platform_name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Event title</label><input class="form-control" name="title" value="{{ $v('title', $event->title) }}" required></div>
            <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="4" name="description">{{ $v('description', $event->description) }}</textarea></div>
            <div class="col-md-4"><label class="form-label">Event date</label><input type="date" class="form-control" name="event_date" value="{{ $v('event_date', $event->event_date?->format('Y-m-d')) }}"></div>
            <div class="col-md-4"><label class="form-label">Start time</label><input type="time" class="form-control" name="start_time" value="{{ $v('start_time', $time($event->start_time)) }}"></div>
            <div class="col-md-4"><label class="form-label">End time</label><input type="time" class="form-control" name="end_time" value="{{ $v('end_time', $time($event->end_time)) }}"></div>
            <div class="col-md-6"><label class="form-label">Venue</label><input class="form-control" name="venue" value="{{ $v('venue', $event->venue) }}"></div>
            <div class="col-md-6"><label class="form-label">Address</label><input class="form-control" name="address" value="{{ $v('address', $event->address) }}"></div>
            <div class="col-md-6"><label class="form-label">Contact number</label><input class="form-control" name="contact_phone" value="{{ $v('contact_phone', $event->contact_phone) }}"></div>
            <div class="col-md-6"><label class="form-label">Contact email</label><input type="email" class="form-control" name="contact_email" value="{{ $v('contact_email', $event->contact_email) }}"></div>
            <div class="col-12"><label class="form-label">Booking instructions</label><textarea class="form-control" rows="4" name="booking_instructions">{{ $v('booking_instructions', $event->booking_instructions) }}</textarea></div>
            <div class="col-12"><label class="form-label">Terms &amp; conditions</label><textarea class="form-control" rows="4" name="terms">{{ $v('terms', $event->terms) }}</textarea></div>
        </div></div>

        <div class="card"><div class="card-header">Email verification (OTP)</div><div class="card-body row g-3">
            <div class="col-md-4"><label class="form-label">OTP expiry (minutes)</label><input type="number" min="1" max="60" class="form-control" name="otp_expiry_minutes" value="{{ $v('otp_expiry_minutes', $event->setting('otp_expiry_minutes')) }}" required></div>
            <div class="col-md-4"><label class="form-label">Max verification attempts</label><input type="number" min="1" max="20" class="form-control" name="otp_max_attempts" value="{{ $v('otp_max_attempts', $event->setting('otp_max_attempts')) }}" required></div>
            <div class="col-md-4"><label class="form-label">Resend cooldown (seconds)</label><input type="number" min="10" max="600" class="form-control" name="otp_resend_cooldown" value="{{ $v('otp_resend_cooldown', $event->setting('otp_resend_cooldown')) }}" required></div>
        </div></div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3"><div class="card-header">Booking rules</div><div class="card-body d-grid gap-3">
            <div class="form-check form-switch"><input type="hidden" name="bookings_enabled" value="0"><input class="form-check-input" type="checkbox" role="switch" name="bookings_enabled" value="1" id="be" {{ old('bookings_enabled', $event->bookings_enabled) ? 'checked' : '' }}><label class="form-check-label" for="be">Online booking enabled</label></div>
            <div><label class="form-label">Booking opens</label><input type="datetime-local" class="form-control" name="booking_opens_at" value="{{ $v('booking_opens_at', $fmtDT($event->booking_opens_at)) }}"></div>
            <div><label class="form-label">Booking closes</label><input type="datetime-local" class="form-control" name="booking_closes_at" value="{{ $v('booking_closes_at', $fmtDT($event->booking_closes_at)) }}"></div>
            <div class="row g-2">
                <div class="col-5"><label class="form-label">Currency</label><input class="form-control" name="currency" maxlength="8" value="{{ $v('currency', $event->currency) }}" required></div>
                <div class="col-7"><label class="form-label">Max tickets / customer</label><input type="number" min="1" class="form-control" name="max_tickets_per_customer" value="{{ $v('max_tickets_per_customer', $event->max_tickets_per_customer) }}" required></div>
            </div>
            @foreach([
                'payment_required_before_approval' => 'Require full payment before approval',
                'cancellation_release_inventory' => 'Release inventory when an approved booking is cancelled',
                'collect_attendee_details' => 'Collect attendee names for table bookings',
                'one_booking_per_email' => 'Restrict to one active booking per email',
            ] as $k => $label)
                <div class="form-check form-switch"><input type="hidden" name="{{ $k }}" value="0"><input class="form-check-input" type="checkbox" role="switch" name="{{ $k }}" value="1" id="{{ $k }}" {{ $flag($k) }}><label class="form-check-label" for="{{ $k }}">{{ $label }}</label></div>
            @endforeach
            <div><label class="form-label">Payment methods (one per line)</label><textarea class="form-control" rows="3" name="payment_methods" required>{{ $v('payment_methods', $event->setting('payment_methods')) }}</textarea></div>
        </div></div>

        <div class="card"><div class="card-header">Poster / banner</div><div class="card-body">
            @if($event->posterUrl())<img src="{{ $event->posterUrl() }}" class="img-fluid rounded mb-3" alt="Current poster">@endif
            <input type="file" class="form-control" name="poster" accept=".png,.jpg,.jpeg,.webp,image/*">
            <div class="form-text">PNG, JPG or WebP, max 5 MB.</div>
        </div></div>
    </div>
</div>
<div class="mt-3"><button class="btn btn-gold btn-lg"><i class="bi bi-save me-1"></i>Save configuration</button></div>
</form>
@endsection
