<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('subject')</title></head>
<body style="margin:0;padding:0;background:#eef1f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f7;padding:24px 0;"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#0b1530;padding:28px 32px;text-align:center;">
        <div style="color:#e6c473;font-size:13px;letter-spacing:2px;text-transform:uppercase;">{{ $event->platform_name }}</div>
        <div style="color:#ffffff;font-size:22px;font-weight:bold;margin-top:8px;font-family:Georgia,serif;">{{ $event->title }}</div>
    </td></tr>
    <tr><td style="height:4px;background:#c9a24a;font-size:0;line-height:0;">&nbsp;</td></tr>
    <tr><td style="padding:32px;font-size:15px;line-height:1.6;">@yield('body')</td></tr>
    <tr><td style="background:#f6f7fb;padding:20px 32px;font-size:12px;color:#6b7280;text-align:center;">
        @if($event->event_date){{ $event->event_date->format('D, d M Y') }}@if($event->start_time) · {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}@endif @endif
        @if($event->venue) · {{ $event->venue }}@endif<br>
        @if($event->contact_email)Questions? <a href="mailto:{{ $event->contact_email }}" style="color:#8a6d1f;">{{ $event->contact_email }}</a>@endif
        @if($event->contact_phone) · {{ $event->contact_phone }}@endif
    </td></tr>
</table></td></tr></table>
</body></html>
