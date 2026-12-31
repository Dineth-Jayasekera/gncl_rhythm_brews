@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
@php
$cards = [
    ['Total bookings', $stats['total'], 'journal-text', 'blue'],
    ['Pending', $stats['pending'], 'hourglass-split', 'amber'],
    ['Approved', $stats['approved'], 'check2-circle', 'green'],
    ['Rejected', $stats['rejected'], 'x-circle', 'red'],
    ['Tickets booked', $stats['tickets_booked'], 'ticket-perforated', 'gold'],
    ['Tickets available', $stats['tickets_available'], 'ticket', 'slate'],
    ['Total tables', $stats['tables_total'], 'grid-3x3-gap', 'blue'],
    ['Available tables', $stats['tables_available'], 'grid', 'green'],
    ['Pending table bookings', $stats['tables_pending'], 'hourglass', 'amber'],
    ['Approved table bookings', $stats['tables_approved'], 'check-square', 'green'],
    ['Expected revenue', $event->money($stats['revenue_expected']), 'graph-up-arrow', 'gold'],
    ['Confirmed revenue', $event->money($stats['revenue_confirmed']), 'cash-stack', 'green'],
];
@endphp
<div class="row g-3 mb-4">
    @foreach($cards as [$label, $value, $icon, $color])
        <div class="col-6 col-md-4 col-xl-3 col-xxl-2">
            <div class="card h-100"><div class="stat"><div class="ico ico-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
                <div><div class="v">{{ $value }}</div><div class="l">{{ $label }}</div></div></div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Bookings by day (last 14 days)</div><div class="card-body"><div class="chart-box"><canvas id="cDay"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Booking status</div><div class="card-body"><div class="chart-box"><canvas id="cStatus"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Individual vs table bookings</div><div class="card-body"><div class="chart-box"><canvas id="cType"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Expected vs confirmed revenue</div><div class="card-body"><div class="chart-box"><canvas id="cRev"></canvas></div></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Payments received by day</div><div class="card-body"><div class="chart-box"><canvas id="cPay"></canvas></div></div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between"><span>Recent bookings</span><a href="{{ route('admin.bookings') }}" class="small">View all</a></div>
    <div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Reference</th><th>Customer</th><th>Type</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($recent as $b)
            <tr><td class="ticket-code">{{ $b->reference }}</td><td>{{ $b->customer_name }}</td><td class="text-capitalize">{{ $b->booking_type }}</td>
                <td>{{ $event->money($b->total_amount) }}</td><td><span class="badge badge-status st-{{ $b->status }}">{{ $b->status }}</span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.bookings.show', $b) }}">View</a></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No bookings yet.</td></tr>
        @endforelse
        </tbody></table></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const C = @json($charts); const cur = @json($event->currency);
const navy = '#0b1530', gold = '#c9a24a';
const opt = { responsive: true, maintainAspectRatio: false };
new Chart('cDay', { type: 'line', data: { labels: C.labels, datasets: [{ label: 'Bookings', data: C.bookings_by_day, borderColor: navy, backgroundColor: 'rgba(11,21,48,.1)', fill: true, tension: .3 }] }, options: { ...opt, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } } });
new Chart('cStatus', { type: 'doughnut', data: { labels: ['Pending', 'Approved', 'Rejected', 'Cancelled'], datasets: [{ data: C.status, backgroundColor: ['#f59e0b', '#16a34a', '#dc2626', '#9ca3af'] }] }, options: opt });
new Chart('cType', { type: 'pie', data: { labels: ['Individual tickets', 'Tables'], datasets: [{ data: C.type, backgroundColor: [navy, gold] }] }, options: opt });
new Chart('cRev', { type: 'bar', data: { labels: ['Expected', 'Confirmed'], datasets: [{ data: C.revenue, backgroundColor: [gold, '#16a34a'] }] }, options: { ...opt, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => `${cur} ${Number(c.parsed.y).toLocaleString()}` } } }, scales: { y: { beginAtZero: true } } } });
new Chart('cPay', { type: 'bar', data: { labels: C.labels, datasets: [{ data: C.revenue_by_day, backgroundColor: '#16a34a' }] }, options: { ...opt, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
</script>
@endpush
