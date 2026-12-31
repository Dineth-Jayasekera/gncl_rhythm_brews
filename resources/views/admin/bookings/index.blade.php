@extends('layouts.admin')
@section('title', 'Bookings')

@section('content')
<div class="card mb-3"><div class="card-body">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label small">Status</label><select name="status" class="form-select form-select-sm"><option value="">All</option>@foreach(['pending','approved','rejected','cancelled'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small">Type</label><select name="type" class="form-select form-select-sm"><option value="">All</option><option value="individual" @selected(request('type')==='individual')>Individual</option><option value="table" @selected(request('type')==='table')>Table</option></select></div>
        <div class="col-6 col-md-2"><label class="form-label small">Payment</label><select name="payment" class="form-select form-select-sm"><option value="">All</option>@foreach(['unpaid','partial','paid'] as $s)<option value="{{ $s }}" @selected(request('payment')===$s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label small">Customer email</label><input name="email" value="{{ request('email') }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-md-3"><label class="form-label small">Reference</label><input name="reference" value="{{ request('reference') }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-md-2"><label class="form-label small">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-md-2"><label class="form-label small">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
        <div class="col-12 col-md-8 d-flex gap-2 justify-content-md-end">
            <button class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
            <a href="{{ route('admin.bookings') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            <a href="{{ route('admin.bookings.export', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download"></i> CSV</a>
        </div>
    </form>
</div></div>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Reference</th><th>Customer</th><th>Mobile</th><th>Type</th><th>Qty</th><th>Table</th><th>Total</th><th>Date</th><th>Status</th><th>Payment</th><th></th></tr></thead>
    <tbody>
    @forelse($bookings as $b)
        <tr>
            <td class="ticket-code">{{ $b->reference }}</td>
            <td>{{ $b->customer_name }}<div class="small text-muted">{{ $b->customer_email }}</div></td>
            <td class="text-nowrap">{{ $b->customer_mobile }}</td>
            <td class="text-capitalize">{{ $b->booking_type }}</td><td>{{ $b->quantity }}</td><td>{{ $b->table?->name ?? '—' }}</td>
            <td class="text-nowrap">{{ $event->money($b->total_amount) }}</td>
            <td class="text-nowrap">{{ $b->created_at->format('d M Y H:i') }}</td>
            <td><span class="badge badge-status st-{{ $b->status }}">{{ $b->status }}</span></td>
            <td><span class="badge badge-status st-{{ $b->payment_status }}">{{ $b->payment_status }}</span></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.bookings.show', $b) }}">View</a></td>
        </tr>
    @empty
        <tr><td colspan="11" class="text-center text-muted py-4">No bookings match your filters.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($bookings->hasPages())<div class="card-footer">{{ $bookings->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
