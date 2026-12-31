<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    @page { margin: 28px; }
    body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
    .ticket { border: 2px solid #0b1530; border-radius: 10px; margin-bottom: 22px; page-break-inside: avoid; }
    .head { background: #0b1530; color: #e6c473; padding: 14px 18px; }
    .head .t { font-size: 17px; font-weight: bold; color: #ffffff; }
    .head .p { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; }
    .bar { height: 5px; background: #c9a24a; }
    table.body { width: 100%; border-collapse: collapse; }
    table.body td { padding: 12px 18px; vertical-align: top; }
    .lbl { font-size: 9px; text-transform: uppercase; color: #6b7280; letter-spacing: 1px; }
    .val { font-size: 13px; font-weight: bold; margin-bottom: 8px; }
    .num { font-family: DejaVu Sans Mono, monospace; font-size: 13px; letter-spacing: 1px; }
    .qr { width: 140px; height: 140px; }
    .foot { border-top: 1px dashed #9ca3af; padding: 8px 18px; font-size: 9px; color: #6b7280; }
</style></head>
<body>
@foreach($tickets as $t)
<div class="ticket">
    <div class="head"><div class="p">{{ $event->platform_name }}</div><div class="t">{{ $event->title }}</div></div>
    <div class="bar"></div>
    <table class="body"><tr>
        <td style="width:62%">
            <div class="lbl">Ticket number</div><div class="val num">{{ $t->ticket_number }}</div>
            <div class="lbl">Ticket holder</div><div class="val">{{ $t->holder_name }}</div>
            <div class="lbl">Category</div><div class="val">{{ $t->categoryLabel() }}@if($t->table) – Table {{ $t->table->name }}@endif</div>
            <div class="lbl">Booking reference</div><div class="val">{{ $booking->reference }}</div>
            <div class="lbl">Date &amp; venue</div>
            <div class="val">{{ $event->event_date?->format('D, d M Y') }}@if($event->start_time), {{ \Carbon\Carbon::parse($event->start_time)->format('h:i A') }}@endif<br>{{ $event->venue }}@if($event->address), {{ $event->address }}@endif</div>
        </td>
        <td style="text-align:center;"><img class="qr" src="{{ $qr[$t->id] }}"><div class="lbl" style="margin-top:4px;">Scan at entrance</div></td>
    </tr></table>
    <div class="foot">Valid for one entry only. Ticket {{ $loop->iteration }} of {{ $loop->count }}.</div>
</div>
@endforeach
</body></html>
