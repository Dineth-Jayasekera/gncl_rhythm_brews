<?php

namespace App\Services;

use App\Jobs\SendBookingEmail;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Payment;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

class EmailNotificationService
{
    private const SUBJECTS = [
        'received' => 'Booking request received',
        'approved' => 'Booking approved',
        'rejected' => 'Booking update',
        'cancelled' => 'Booking cancelled',
        'payment' => 'Payment received',
        'tickets' => 'Your tickets',
    ];

    public function __construct(private PhpMailerService $mailer, private TicketGenerationService $tickets) {}

    public function bookingReceived(Booking $b): void { $this->queue($b, 'received'); }

    public function bookingApproved(Booking $b): void
    {
        $this->queue($b, 'approved');
        $this->queue($b, 'tickets');
    }

    public function bookingRejected(Booking $b): void { $this->queue($b, 'rejected'); }

    public function bookingCancelled(Booking $b): void { $this->queue($b, 'cancelled'); }

    public function paymentReceived(Payment $p): void { $this->queue($p->booking, 'payment', $p->id); }

    private function queue(Booking $b, string $type, ?int $paymentId = null): void
    {
        $subject = $this->subject($b, $type);
        $log = EmailLog::create([
            'booking_id' => $b->id, 'to_email' => $b->customer_email, 'type' => $type, 'subject' => $subject, 'status' => 'queued',
        ]);
        SendBookingEmail::dispatch($log->id, $b->id, $type, $paymentId)->afterCommit();
    }

    private function subject(Booking $b, string $type): string
    {
        return self::SUBJECTS[$type].' - '.$b->reference;
    }

    /** Builds and sends the email. Throws on failure so the queue can retry. */
    public function deliver(EmailLog $log, Booking $b, string $type, ?int $paymentId): void
    {
        $b->load('event', 'items', 'table', 'tickets.category', 'tickets.table');
        $payment = $paymentId ? Payment::find($paymentId) : null;

        $html = View::make('emails.'.$type, [
            'event' => $b->event, 'booking' => $b, 'payment' => $payment,
            'downloadUrl' => $b->status === 'approved' ? URL::signedRoute('tickets.download', ['booking' => $b->reference]) : null,
        ])->render();

        $attachments = [];
        if ($type === 'tickets') {
            $attachments[] = ['data' => $this->tickets->pdf($b), 'name' => 'tickets-'.$b->reference.'.pdf', 'mime' => 'application/pdf'];
        }

        try {
            $this->mailer->send($b->customer_email, $this->subject($b, $type), $html, $attachments, $b->customer_name);
            $log->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            throw $e;
        }
    }

    public function sendTest(string $to): void
    {
        $event = \App\Models\Event::current();
        $html = View::make('emails.test', ['event' => $event])->render();
        $this->mailer->send($to, 'SMTP test - '.($event?->platform_name ?? config('app.name')), $html);
    }
}
