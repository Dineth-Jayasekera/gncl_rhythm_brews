@extends('emails.layout')
@section('subject', 'Booking approved')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>Great news – your booking for <strong>{{ $event->title }}</strong> has been <strong style="color:#15803d;">approved</strong>.</p>
@include('emails.partials.summary')
<p><strong>Payment bank details</strong></p>
@include('emails.partials.bank-details')
@if($booking->table)<p>Your table: <strong>{{ $booking->table->name }}</strong> ({{ $booking->quantity }} tickets).</p>@endif
<p style="margin-bottom:6px;"><strong>Your tickets</strong></p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border:1px solid #e5e7eb;border-radius:8px;">
    @foreach($booking->tickets->where('status','valid') as $t)
    <tr><td style="padding:8px 12px;border-top:{{ $loop->first ? '0' : '1px solid #eef0f4' }};font-family:monospace;">{{ $t->ticket_number }}</td>
        <td style="padding:8px 12px;border-top:{{ $loop->first ? '0' : '1px solid #eef0f4' }};text-align:right;">{{ $t->holder_name }}</td></tr>
    @endforeach
</table>
@if($booking->payment_status !== 'paid')
<p style="margin-top:18px;background:#fff8e6;border:1px solid #f1dfa5;padding:12px 14px;border-radius:8px;">Outstanding balance: <strong>{{ $event->money($booking->balanceDue()) }}</strong>. Please complete payment as instructed by the organisers and quote reference <strong>{{ $booking->reference }}</strong>.</p>
@endif
@if($downloadUrl)
<p style="text-align:center;margin:26px 0;"><a href="{{ $downloadUrl }}" style="background:#c9a24a;color:#1a1405;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:8px;display:inline-block;">Download tickets (PDF)</a></p>
@endif
<p style="color:#6b7280;font-size:13px;">A PDF with QR codes is also attached in a separate email. Please present your QR code at the entrance.</p>
@endsection
