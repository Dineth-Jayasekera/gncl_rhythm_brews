<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\ServiceException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentService
{
    public function __construct(private EmailNotificationService $emails) {}

    public function record(Booking $booking, array $data, ?UploadedFile $receipt, Admin $admin): Payment
    {
        $payment = DB::transaction(function () use ($booking, $data, $receipt, $admin) {
            $b = Booking::lockForUpdate()->findOrFail($booking->id);

            if (! in_array($b->status, ['pending', 'approved'], true)) {
                throw new ServiceException('Payments can only be recorded against pending or approved bookings.', 422);
            }
            if ((float) $data['amount'] > $b->balanceDue() + 0.001) {
                throw new ServiceException('Amount exceeds the outstanding balance of '.number_format($b->balanceDue(), 2).'.', 422);
            }

            $payment = $b->payments()->create([
                'recorded_by' => $admin->id,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'notes' => $data['notes'] ?? null,
                'receipt_path' => $receipt ? $receipt->store('receipts', 'local') : null,
            ]);

            $this->refreshStatus($b);

            return $payment;
        });

        $this->emails->paymentReceived($payment);

        return $payment;
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $b = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            if ($payment->receipt_path) {
                Storage::disk('local')->delete($payment->receipt_path);
            }
            $payment->delete();
            $this->refreshStatus($b);
        });
    }

    private function refreshStatus(Booking $b): void
    {
        $paid = (float) $b->payments()->sum('amount');
        $b->amount_paid = $paid;
        $b->payment_status = $paid <= 0 ? 'unpaid' : ($paid + 0.001 >= (float) $b->total_amount ? 'paid' : 'partial');
        $b->save();
    }
}
