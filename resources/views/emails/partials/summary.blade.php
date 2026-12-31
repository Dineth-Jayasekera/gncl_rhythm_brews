<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;margin:18px 0;font-size:14px;">
    <tr><td style="padding:10px 14px;color:#6b7280;">Reference</td><td style="padding:10px 14px;text-align:right;"><strong>{{ $booking->reference }}</strong></td></tr>
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">Booking type</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $booking->booking_type === 'table' ? 'Table booking' : 'Individual tickets' }}</td></tr>
    @foreach($booking->items as $item)
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">{{ $item->description }}</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $booking->booking_type === 'table' ? '' : $item->quantity.' × ' }}{{ $event->money($item->unit_price) }}</td></tr>
    @endforeach
    <tr><td style="padding:10px 14px;color:#6b7280;border-top:1px solid #eef0f4;">Tickets</td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;">{{ $booking->quantity }}</td></tr>
    <tr><td style="padding:10px 14px;border-top:1px solid #eef0f4;"><strong>Total</strong></td><td style="padding:10px 14px;text-align:right;border-top:1px solid #eef0f4;"><strong>{{ $event->money($booking->total_amount) }}</strong></td></tr>
</table>
