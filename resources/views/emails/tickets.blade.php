@extends('emails.layout')
@section('subject', 'Your tickets')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>Your {{ $booking->tickets->where('status','valid')->count() }} ticket(s) for <strong>{{ $event->title }}</strong> are attached to this email as a PDF. Each ticket carries a unique QR code that will be scanned at the entrance.</p>
@if($downloadUrl)
<p style="text-align:center;margin:26px 0;"><a href="{{ $downloadUrl }}" style="background:#c9a24a;color:#1a1405;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:8px;display:inline-block;">Download tickets (PDF)</a></p>
@endif
<p style="color:#6b7280;font-size:13px;">Each ticket can be checked in only once – please do not share your QR codes publicly.</p>
@endsection
