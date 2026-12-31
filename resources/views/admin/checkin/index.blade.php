@extends('layouts.admin')
@section('title', 'Ticket check-in')

@section('content')
<div class="row justify-content-center"><div class="col-lg-6">
    <div class="card mb-3"><div class="card-body">
        <form method="get" action="{{ route('admin.checkin') }}" class="d-flex gap-2">
            <input name="code" value="{{ $code }}" class="form-control form-control-lg" placeholder="Enter or scan ticket number" autofocus autocomplete="off">
            <button class="btn btn-primary btn-lg">Verify</button>
        </form>
    </div></div>

    @if($searched && !$ticket)
        <div class="alert alert-danger"><i class="bi bi-x-octagon me-1"></i> Ticket not found. Please check the code.</div>
    @elseif($ticket)
        @php
            $valid = $ticket->status === 'valid' && $ticket->booking->status === 'approved';
            $used = $ticket->checkin;
        @endphp
        <div class="card border-{{ !$valid ? 'danger' : ($used ? 'warning' : 'success') }} border-2"><div class="card-body">
            <div class="text-center mb-3">
                @if(!$valid)<div class="display-6 text-danger"><i class="bi bi-x-octagon"></i></div><h4 class="text-danger">Invalid ticket</h4>
                @elseif($used)<div class="display-6 text-warning"><i class="bi bi-exclamation-triangle"></i></div><h4 class="text-warning">Already checked in</h4>
                @else<div class="display-6 text-success"><i class="bi bi-check-circle"></i></div><h4 class="text-success">Valid ticket</h4>@endif
            </div>
            <dl class="row mb-3">
                <dt class="col-5">Ticket</dt><dd class="col-7 ticket-code">{{ $ticket->ticket_number }}</dd>
                <dt class="col-5">Holder</dt><dd class="col-7">{{ $ticket->holder_name }}</dd>
                <dt class="col-5">Booking</dt><dd class="col-7"><a href="{{ route('admin.bookings.show', $ticket->booking) }}">{{ $ticket->booking->reference }}</a></dd>
                <dt class="col-5">Category</dt><dd class="col-7">{{ $ticket->category?->name ?? '—' }}</dd>
                <dt class="col-5">Table</dt><dd class="col-7">{{ $ticket->table?->name ?? '—' }}</dd>
                @if($used)<dt class="col-5">Checked in</dt><dd class="col-7">{{ $used->checked_in_at->format('d M Y H:i') }}@if($used->admin) by {{ $used->admin->name }}@endif</dd>@endif
            </dl>
            @if($valid && !$used)
                <form method="post" action="{{ route('admin.checkin.submit') }}">@csrf<input type="hidden" name="code" value="{{ $ticket->ticket_number }}">
                    <button class="btn btn-success btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Check in</button></form>
            @endif
        </div></div>
    @endif
</div></div>
@endsection
