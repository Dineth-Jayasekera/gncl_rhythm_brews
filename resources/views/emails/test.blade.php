@extends('emails.layout')
@section('subject', 'SMTP test')
@section('body')
<p style="margin-top:0;"><strong>Success!</strong> Your SMTP configuration is working. Emails from {{ $event?->platform_name ?? config('app.name') }} will be delivered with these settings.</p>
@endsection
