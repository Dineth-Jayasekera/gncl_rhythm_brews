@extends('emails.layout')
@section('subject', 'Payment received')
@section('body')
<p style="margin-top:0;">Dear {{ $booking->customer_name }},</p>
<p>We have recorded a payment for booking <strong>{{ $booking->reference }}</strong>.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;margin:18px 0;font-size:14px;">
    <tr><td style="padding:10px 14px;color:#6b7280;">Amount received</td><td style="padding:10px 14px;text-align:right;"><strong>{{ $event->money($payment->amount) }}</strong></td></tr>
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">Method</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $payment->method }}</td></tr>
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">Date</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $payment->paid_at->format('d M Y') }}</td></tr>
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">Total paid so far</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $event->money($booking->amount_paid) }} of {{ $event->money($booking->total_amount) }}</td></tr>
</table>
<p>Payment status: <strong>{{ ucfirst($booking->payment_status) }}</strong>. Note that payment and booking approval are processed separately.</p>
@endsection
