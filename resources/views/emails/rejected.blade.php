@extends('emails.layout')
@section('subject', 'Booking update')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>We're sorry – we were unable to approve your booking request <strong>{{ $booking->reference }}</strong> for <strong>{{ $event->title }}</strong>.</p>
@if($booking->rejection_reason)
<p style="background:#fef2f2;border:1px solid #fecaca;padding:12px 14px;border-radius:8px;"><strong>Reason:</strong> {{ $booking->rejection_reason }}</p>
@endif
<p>The tickets or table you requested have been released. You are welcome to submit a new booking request.</p>
@endsection
