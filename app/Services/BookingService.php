<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Support\ServiceException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private TableReservationService $tables,
        private TicketGenerationService $tickets,
        private EmailNotificationService $emails,
    ) {}

    public static function newReference(): string
    {
        do {
            $ref = 'LCG-' . strtoupper(substr(str_replace(['0', 'O', '1', 'I', 'L'], '', Str::upper(Str::random(16))), 0, 8));
        } while (strlen($ref) < 12 || Booking::where('reference', $ref)->exists());

        return $ref;
    }

    /**
     * All prices and availability are recalculated here; client values are never trusted.
     *
     * @param  array{type:string,ticket_category_id?:int,quantity?:int,table_id?:int,name:string,mobile:string,special_requirements?:?string,attendees?:?array,reference?:?string}  $data
     */
    public function create(Event $event, string $email, array $data, ?string $ip = null): Booking
    {
        if ($reason = $event->bookingClosedReason()) {
            throw new ServiceException($reason, 403);
        }

        $email = strtolower($email);

        if (
            $event->setting('one_booking_per_email')
            && Booking::where('event_id', $event->id)->where('customer_email', $email)->holdingInventory()->exists()
        ) {
            throw new ServiceException('This email address already has a booking for this event.', 422);
        }

        try {
            $booking = DB::transaction(function () use ($event, $email, $data, $ip) {
                $reference = $data['reference'] ?? null;
                if (! $reference || Booking::where('reference', $reference)->exists()) {
                    $reference = self::newReference();
                }

                $base = [
                    'reference' => $reference,
                    'event_id' => $event->id,
                    'customer_name' => $data['name'],
                    'customer_email' => $email,
                    'customer_mobile' => $data['mobile'],
                    'special_requirements' => $data['special_requirements'] ?? null,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'ip_address' => $ip,
                ];

                if ($data['type'] === 'table') {
                    $table = $this->tables->lockAvailable($event, (int) $data['table_id']);
                    $this->assertNoRecentDuplicate($event, $email, ['table_id' => $table->id]);

                    $tableTicketCount = $table->capacity;
                    $attendees = null;
                    if ($event->setting('collect_attendee_details')) {
                        $attendees = collect($data['attendees'] ?? [])->take($tableTicketCount)
                            ->map(fn($a) => ['name' => trim((string) ($a['name'] ?? '')), 'phone' => trim((string) ($a['phone'] ?? ''))])
                            ->values()->all();
                    }

                    $booking = Booking::create($base + [
                        'booking_type' => 'table',
                        'table_id' => $table->id,
                        'active_table_id' => $table->id,
                        'quantity' => $tableTicketCount,
                        'total_amount' => $table->price,
                        'attendees' => $attendees,
                    ]);
                    $soleCategory = $event->ticketCategories()->where('is_active', true)->lockForUpdate()->first();
                    $hasMultipleActiveCategories = $event->ticketCategories()->where('is_active', true)->count() > 1;
                    $booking->items()->create([
                        'ticket_category_id' => $hasMultipleActiveCategories ? null : $soleCategory?->id,
                        'table_id' => $table->id,
                        'description' => "Table {$table->name} ({$tableTicketCount} tickets)",
                        'quantity' => 1,
                        'unit_price' => $table->price,
                        'total_price' => $table->price,
                    ]);
                } else {
                    $qty = (int) $data['quantity'];
                    $category = TicketCategory::where('event_id', $event->id)->where('is_active', true)
                        ->lockForUpdate()->find((int) $data['ticket_category_id']);
                    if (! $category) {
                        throw new ServiceException('The selected ticket category is not available.', 422);
                    }

                    $max = (int) $event->max_tickets_per_customer;
                    if ($qty < 1 || ($max > 0 && $qty > $max)) {
                        throw new ServiceException("You can book between 1 and {$max} tickets.", 422);
                    }
                    if ($max > 0) {
                        $already = (int) Booking::where('event_id', $event->id)->where('customer_email', $email)
                            ->where('booking_type', 'individual')->holdingInventory()->sum('quantity');
                        if ($already + $qty > $max) {
                            throw new ServiceException("The maximum is {$max} tickets per customer (you already hold {$already}).", 422);
                        }
                    }
                    if ($qty > $category->availableCount()) {
                        throw new ServiceException('Not enough tickets remaining in this category.', 409, ['available' => $category->availableCount()]);
                    }
                    $this->assertNoRecentDuplicate($event, $email, ['quantity' => $qty, 'booking_type' => 'individual']);

                    $total = round($category->price * $qty, 2);
                    $booking = Booking::create($base + ['booking_type' => 'individual', 'quantity' => $qty, 'total_amount' => $total]);
                    $booking->items()->create([
                        'ticket_category_id' => $category->id,
                        'description' => $category->name,
                        'quantity' => $qty,
                        'unit_price' => $category->price,
                        'total_price' => $total,
                    ]);
                }

                $this->history($booking, null, 'pending', 'Booking request submitted by customer');

                return $booking;
            }, 3);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ServiceException('Sorry, this table has just been reserved by someone else. Please choose another table.', 409);
            }
            throw $e;
        }

        $this->emails->bookingReceived($booking);

        return $booking;
    }

    private function assertNoRecentDuplicate(Event $event, string $email, array $match): void
    {
        $q = Booking::where('event_id', $event->id)->where('customer_email', $email)
            ->where('status', 'pending')->where('created_at', '>', now()->subMinute());
        foreach ($match as $k => $v) {
            $q->where($k, $v);
        }
        if ($q->exists()) {
            throw new ServiceException('A matching booking was just submitted. Please check your email before booking again.', 409);
        }
    }

    /** @param array<int,int> $allocations table_id => seats (individual bookings only) */
    public function approve(Booking $booking, Admin $admin, array $allocations = []): Booking
    {
        $booking = DB::transaction(function () use ($booking, $admin, $allocations) {
            $b = Booking::with('event')->lockForUpdate()->findOrFail($booking->id);

            if ($b->status !== 'pending') {
                throw new ServiceException("Only pending bookings can be approved (current status: {$b->status}).", 409);
            }
            if ($b->event->setting('payment_required_before_approval') && $b->payment_status !== 'paid') {
                throw new ServiceException('Payment must be fully recorded before this booking can be approved.', 422);
            }

            $tableIds = $b->booking_type === 'individual' ? $this->tables->allocate($b->event, $allocations, $b->quantity) : [];
            $this->tickets->generate($b, $tableIds);
            $note = $tableIds ? 'Approved; seated: ' . collect(array_count_values($tableIds))->map(fn($n, $id) => "table #{$id} x{$n}")->implode(', ') : 'Approved by administrator';
            $this->history($b, 'pending', 'approved', $note, $admin->id);
            $b->update(['status' => 'approved', 'approved_at' => now()]);

            return $b;
        });

        $this->emails->bookingApproved($booking);

        return $booking;
    }

    public function reject(Booking $booking, Admin $admin, string $reason): Booking
    {
        $booking = DB::transaction(function () use ($booking, $admin, $reason) {
            $b = Booking::lockForUpdate()->findOrFail($booking->id);
            if ($b->status !== 'pending') {
                throw new ServiceException("Only pending bookings can be rejected (current status: {$b->status}).", 409);
            }

            $this->tables->release($b);
            $this->history($b, 'pending', 'rejected', $reason, $admin->id);
            $b->fill(['status' => 'rejected', 'rejection_reason' => $reason, 'rejected_at' => now()])->save();

            return $b;
        });

        $this->emails->bookingRejected($booking);

        return $booking;
    }

    public function cancel(Booking $booking, Admin $admin, string $reason): Booking
    {
        $booking = DB::transaction(function () use ($booking, $admin, $reason) {
            $b = Booking::with('event')->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($b->status, ['pending', 'approved'], true)) {
                throw new ServiceException("This booking cannot be cancelled (current status: {$b->status}).", 409);
            }

            // Pending requests always free their inventory; approved ones follow the configured rule.
            $release = $b->status === 'pending' || (bool) $b->event->setting('cancellation_release_inventory');
            $from = $b->status;

            if ($release) {
                $this->tables->release($b);
            }
            $b->tickets()->update(['status' => 'cancelled']);
            $this->history($b, $from, 'cancelled', $reason . ($release ? '' : ' (inventory retained per cancellation policy)'), $admin->id);
            $b->fill(['status' => 'cancelled', 'cancellation_reason' => $reason, 'cancelled_at' => now()])->save();

            return $b;
        });

        $this->emails->bookingCancelled($booking);

        return $booking;
    }

    public function history(Booking $b, ?string $from, string $to, ?string $note = null, ?int $adminId = null): void
    {
        BookingStatusHistory::create([
            'booking_id' => $b->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note ? Str::limit($note, 480) : null,
            'admin_id' => $adminId,
        ]);
    }
}
