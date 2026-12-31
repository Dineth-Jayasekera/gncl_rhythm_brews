@extends('layouts.admin')
@section('title', 'Booking '.$booking->reference)

@section('content')
@php($balance = max(0, $booking->total_amount - $booking->amount_paid))
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <a href="{{ route('admin.bookings') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    <span class="badge badge-status st-{{ $booking->status }} fs-6">{{ $booking->status }}</span>
    <span class="badge badge-status st-{{ $booking->payment_status }} fs-6">payment: {{ $booking->payment_status }}</span>
    <div class="ms-auto d-flex flex-wrap gap-2">
        @if($booking->status === 'pending')
            <form id="approveForm" method="post" action="{{ route('admin.bookings.approve', $booking) }}" data-confirm="Approve this booking and issue tickets?" data-button="Approve">@csrf<button class="btn btn-success"><i class="bi bi-check2-circle"></i> Approve</button></form>
            <form method="post" action="{{ route('admin.bookings.reject', $booking) }}" data-prompt="Reason for rejection (sent to customer)" data-button="Reject" data-danger="1">@csrf<button class="btn btn-danger"><i class="bi bi-x-circle"></i> Reject</button></form>
        @endif
        @if(in_array($booking->status, ['pending','approved']))
            <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" data-prompt="Reason for cancellation" data-button="Cancel booking" data-danger="1">@csrf<button class="btn btn-outline-danger">Cancel booking</button></form>
        @endif
        @if($booking->status === 'approved')
            <a class="btn btn-gold" href="{{ route('admin.bookings.tickets', $booking) }}"><i class="bi bi-file-earmark-pdf"></i> Tickets PDF</a>
        @endif
    </div>
</div>
@if($assignable->isNotEmpty())
<div class="card mb-3">
    <div class="card-header fw-semibold"><i class="bi bi-grid-3x3-gap"></i> Seat these {{ $booking->quantity }} ticket(s) at a table <span class="text-muted fw-normal small">(optional, applied on approval)</span></div>
    <div class="card-body">
        <div class="row g-2">
            @foreach($assignable as $t)
            <div class="col-6 col-md-3 col-xl-2">
                <label class="form-label small mb-1">Table {{ $t['name'] }} <span class="text-muted">· {{ $t['free'] }} free of {{ $t['capacity'] }}</span></label>
                <input type="number" form="approveForm" name="seats[{{ $t['id'] }}]" min="0" max="{{ min($t['free'], $booking->quantity) }}" value="0" class="form-control form-control-sm">
            </div>
            @endforeach
        </div>
        <div class="small text-muted mt-2">Total seated cannot exceed {{ $booking->quantity }}. Tickets left unassigned have no table.</div>
    </div>
</div>
@endif
@if($booking->status === 'pending' && $event->setting('payment_required_before_approval') && $booking->payment_status !== 'paid')
    <div class="alert alert-warning">Payment is required before approval. Record the full payment below first.</div>
@endif

<div class="row g-3">
<div class="col-lg-7">
    <div class="card mb-3"><div class="card-header">Booking details</div><div class="card-body"><dl class="row mb-0">
        <dt class="col-sm-4">Reference</dt><dd class="col-sm-8 ticket-code">{{ $booking->reference }}</dd>
        <dt class="col-sm-4">Customer</dt><dd class="col-sm-8">{{ $booking->customer_name }}</dd>
        <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $booking->customer_email }}</dd>
        <dt class="col-sm-4">Mobile</dt><dd class="col-sm-8">{{ $booking->customer_mobile }}</dd>
        <dt class="col-sm-4">Type</dt><dd class="col-sm-8 text-capitalize">{{ $booking->booking_type }}@if($booking->table) – Table {{ $booking->table->name }}@endif</dd>
        <dt class="col-sm-4">Submitted</dt><dd class="col-sm-8">{{ $booking->created_at->format('d M Y H:i') }}</dd>
        @if($booking->special_requirements)<dt class="col-sm-4">Special requirements</dt><dd class="col-sm-8">{{ $booking->special_requirements }}</dd>@endif
        @if($booking->rejection_reason)<dt class="col-sm-4">Rejection reason</dt><dd class="col-sm-8">{{ $booking->rejection_reason }}</dd>@endif
        @if($booking->cancellation_reason)<dt class="col-sm-4">Cancellation reason</dt><dd class="col-sm-8">{{ $booking->cancellation_reason }}</dd>@endif
    </dl></div></div>

    <div class="card mb-3"><div class="card-header">Items</div><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th class="text-end">Total</th></tr></thead><tbody>
        @foreach($booking->items as $i)<tr><td>{{ $i->description }}</td><td>{{ $i->quantity }}</td><td>{{ $event->money($i->unit_price) }}</td><td class="text-end">{{ $event->money($i->total_price) }}</td></tr>@endforeach
        <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end">{{ $event->money($booking->total_amount) }}</td></tr>
        <tr><td colspan="3" class="text-end">Paid</td><td class="text-end">{{ $event->money($booking->amount_paid) }}</td></tr>
        <tr><td colspan="3" class="text-end">Balance</td><td class="text-end">{{ $event->money($balance) }}</td></tr>
        </tbody></table></div></div>

    @if(!empty($booking->attendees))
    <div class="card mb-3"><div class="card-header">Attendees</div><ul class="list-group list-group-flush">
        @foreach($booking->attendees as $a)<li class="list-group-item">{{ is_array($a) ? ($a['name'] ?? '') : $a }}</li>@endforeach
    </ul></div>
    @endif

    @if($booking->tickets->isNotEmpty())
    <div class="card mb-3"><div class="card-header">Issued tickets</div><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Ticket no.</th><th>Holder</th><th>Category</th><th>Table</th><th>Status</th><th>Check-in</th></tr></thead><tbody>
        @foreach($booking->tickets as $t)<tr>
            <td class="ticket-code"><a href="{{ route('admin.checkin', ['code' => $t->ticket_number]) }}">{{ $t->ticket_number }}</a></td><td>{{ $t->holder_name }}</td>
            <td>{{ $t->category?->name ?? '—' }}</td><td>{{ $t->table ? 'Table '.$t->table->name : 'Not assigned' }}</td><td>{{ $t->status }}</td>
            <td>{{ $t->checkin ? $t->checkin->checked_in_at->format('d M H:i') : '—' }}</td></tr>@endforeach
        </tbody></table></div></div>
    @endif
</div>

<div class="col-lg-5">
    <div class="card mb-3"><div class="card-header">Payments</div>
        @if($booking->payments->isNotEmpty())<ul class="list-group list-group-flush">
            @foreach($booking->payments as $p)<li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                <div><strong>{{ $event->money($p->amount) }}</strong> <span class="text-muted">via {{ $p->method }}</span>
                    <div class="small text-muted">{{ $p->paid_at->format('d M Y') }}@if($p->reference) · {{ $p->reference }}@endif @if($p->recorder) · by {{ $p->recorder->name }}@endif</div>
                    @if($p->receiptExists())<a class="small" target="_blank" href="{{ route('admin.payments.receipt', $p) }}"><i class="bi bi-paperclip"></i> Receipt</a>@endif</div>
                <form method="post" action="{{ route('admin.payments.destroy', $p) }}" data-confirm="Remove this payment record?" data-danger="1" data-button="Remove">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </li>@endforeach</ul>@endif
        @if(in_array($booking->status, ['pending','approved']))
        <div class="card-body border-top">
            <form method="post" action="{{ route('admin.payments.store', $booking) }}" enctype="multipart/form-data" class="row g-2">@csrf
                <div class="col-6"><label class="form-label small">Method</label><select name="method" class="form-select form-select-sm">@foreach($methods as $m)<option>{{ $m }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label small">Amount ({{ $event->currency }})</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ $balance > 0 ? $balance : '' }}" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="form-label small">Date</label><input type="date" name="paid_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="form-label small">Reference</label><input name="reference" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small">Receipt (PDF/image)</label><input type="file" name="receipt" accept=".pdf,.png,.jpg,.jpeg,.webp" class="form-control form-control-sm"></div>
                <div class="col-12"><input name="notes" placeholder="Notes (optional)" class="form-control form-control-sm"></div>
                <div class="col-12"><button class="btn btn-primary btn-sm w-100">Record payment</button></div>
            </form>
        </div>@endif
    </div>

    <div class="card mb-3"><div class="card-header">Internal notes</div><div class="card-body">
        <form method="post" action="{{ route('admin.bookings.notes', $booking) }}">@csrf @method('PUT')
            <textarea name="admin_notes" rows="3" class="form-control mb-2" placeholder="Visible to administrators only">{{ $booking->admin_notes }}</textarea>
            <button class="btn btn-outline-primary btn-sm">Save notes</button></form></div></div>

    <div class="card"><div class="card-header">Status history</div><ul class="list-group list-group-flush">
        @forelse($booking->histories as $h)<li class="list-group-item small">
            <strong class="text-capitalize">{{ $h->from_status ? $h->from_status.' → ' : '' }}{{ $h->to_status }}</strong>
            <span class="text-muted">· {{ $h->created_at->format('d M H:i') }}@if($h->admin) · {{ $h->admin->name }}@endif</span>
            @if($h->note)<div>{{ $h->note }}</div>@endif</li>
        @empty<li class="list-group-item text-muted small">No history.</li>@endforelse
    </ul></div>
</div>
</div>
@endsection
