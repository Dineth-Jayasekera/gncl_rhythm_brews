@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="card"><div class="stat"><div class="ico ico-green"><i class="bi bi-cash-stack"></i></div><div><div class="v">{{ $event->money($totals['received']) }}</div><div class="l">Total received</div></div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card"><div class="stat"><div class="ico ico-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="v">{{ $event->money($totals['outstanding']) }}</div><div class="l">Outstanding (pending/approved)</div></div></div></div></div>
</div>

@if($unpaid->isNotEmpty())
<div class="card mb-3"><div class="card-header">Bookings awaiting payment</div><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>Reference</th><th>Customer</th><th>Total</th><th>Paid</th><th>Status</th><th></th></tr></thead><tbody>
    @foreach($unpaid as $b)<tr><td class="ticket-code">{{ $b->reference }}</td><td>{{ $b->customer_name }}</td><td>{{ $event->money($b->total_amount) }}</td><td>{{ $event->money($b->amount_paid) }}</td>
        <td><span class="badge badge-status st-{{ $b->payment_status }}">{{ $b->payment_status }}</span></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.bookings.show', $b) }}">Record payment</a></td></tr>@endforeach
    </tbody></table></div></div>
@endif

<div class="card">
    <div class="card-header"><form method="get" class="row g-2">
        <div class="col-sm-5"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search reference / email"></div>
        <div class="col-sm-4"><select name="method" class="form-select form-select-sm"><option value="">All methods</option>@foreach($event->paymentMethods() as $m)<option @selected(request('method')===$m)>{{ $m }}</option>@endforeach</select></div>
        <div class="col-sm-3"><button class="btn btn-primary btn-sm">Filter</button> <a href="{{ route('admin.payments') }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
    </form></div>
    <div class="table-responsive"><table class="table mb-0 align-middle">
        <thead><tr><th>Date</th><th>Booking</th><th>Method</th><th>Reference</th><th>Amount</th><th>Recorded by</th><th>Receipt</th></tr></thead><tbody>
        @forelse($payments as $p)<tr><td>{{ $p->paid_at->format('d M Y') }}</td><td><a class="ticket-code" href="{{ route('admin.bookings.show', $p->booking) }}">{{ $p->booking->reference }}</a></td>
            <td>{{ $p->method }}</td><td>{{ $p->reference ?: '—' }}</td><td>{{ $event->money($p->amount) }}</td><td>{{ $p->recorder?->name ?? '—' }}</td>
            <td>@if($p->receiptExists())<a target="_blank" href="{{ route('admin.payments.receipt', $p) }}"><i class="bi bi-paperclip"></i> View</a>@else — @endif</td></tr>
        @empty<tr><td colspan="7" class="text-center text-muted py-4">No payments recorded.</td></tr>@endforelse
        </tbody></table></div>
    @if($payments->hasPages())<div class="card-footer">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
