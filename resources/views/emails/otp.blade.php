@extends('emails.layout')
@section('subject', 'Verification code')
@section('body')
<p style="margin-top:0;">Hello,</p>
<p>Use the code below to verify your email address and continue booking for <strong>{{ $event->title }}</strong>.</p>
<p style="text-align:center;margin:28px 0;">
    <span style="display:inline-block;background:#0b1530;color:#e6c473;font-size:34px;letter-spacing:10px;font-weight:bold;padding:14px 26px;border-radius:10px;">{{ $code }}</span>
</p>
<p>This code expires in <strong>{{ $minutes }} minutes</strong> and can only be used once. Never share it with anyone.</p>
<p style="color:#6b7280;font-size:13px;">If you didn't request this, you can safely ignore this email.</p>
@endsection
