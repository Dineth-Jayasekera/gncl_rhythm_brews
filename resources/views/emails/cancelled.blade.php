@extends('emails.layout')
@section('subject', 'Booking cancelled')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>Your booking <strong>{{ $booking->reference }}</strong> for <strong>{{ $event->title }}</strong> has been <strong>cancelled</strong>. Any tickets issued for this booking are no longer valid.</p>
@if($booking->cancellation_reason)
<p style="background:#f3f4f6;padding:12px 14px;border-radius:8px;"><strong>Note:</strong> {{ $booking->cancellation_reason }}</p>
@endif
<p>If you have questions, including about refunds, please contact the organisers.</p>
@endsection
