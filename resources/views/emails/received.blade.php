@extends('emails.layout')
@section('subject', 'Booking request received')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>Thank you! We have received your booking request for <strong>{{ $event->title }}</strong>.</p>
@include('emails.partials.summary')
<p><strong>Payment bank details</strong></p>
@include('emails.partials.bank-details')
<p><strong>Your booking is subject to administrator approval.</strong> You will receive an email notification once your booking has been reviewed. No tickets have been issued yet.</p>
@endsection
