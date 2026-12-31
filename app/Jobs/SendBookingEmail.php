<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\EmailLog;
use App\Services\EmailNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBookingEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public function __construct(
        public int $logId,
        public int $bookingId,
        public string $type,
        public ?int $paymentId = null,
    ) {}

    public function handle(EmailNotificationService $service): void
    {
        $log = EmailLog::find($this->logId);
        $booking = Booking::find($this->bookingId);

        if (! $log || ! $booking) {
            return;
        }

        $service->deliver($log, $booking, $this->type, $this->paymentId);
    }
}
