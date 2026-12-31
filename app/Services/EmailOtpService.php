<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\EmailVerification;
use App\Models\Event;
use App\Support\ServiceException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

class EmailOtpService
{
    private const HOURLY_LIMIT = 8;

    public function __construct(private PhpMailerService $mailer) {}

    /** @return array{expires_in:int,cooldown:int} */
    public function send(Event $event, string $email, ?string $ip): array
    {
        $email = strtolower(trim($email));
        $cooldown = (int) $event->setting('otp_resend_cooldown');
        $ttl = (int) $event->setting('otp_expiry_minutes') * 60;

        if ($event->setting('one_booking_per_email')
            && Booking::where('event_id', $event->id)->where('customer_email', $email)->holdingInventory()->exists()) {
            throw new ServiceException('This email address already has a booking for this event.', 422);
        }

        $last = EmailVerification::where('email', $email)->latest('id')->first();
        if ($last && $last->last_sent_at->gt(now()->subSeconds($cooldown))) {
            $wait = $cooldown - $last->last_sent_at->diffInSeconds(now());
            throw new ServiceException('Please wait before requesting another code.', 429, ['retry_after' => max(1, (int) ceil($wait))]);
        }

        $hourly = EmailVerification::where('email', $email)->where('created_at', '>', now()->subHour())->count();
        if ($hourly >= self::HOURLY_LIMIT) {
            throw new ServiceException('Too many verification requests. Please try again later.', 429, ['retry_after' => 600]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = DB::transaction(function () use ($email, $code, $ttl, $event, $ip) {
            EmailVerification::where('email', $email)->whereNull('consumed_at')->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            return EmailVerification::create([
                'email' => $email,
                'code_hash' => Hash::make($code),
                'max_attempts' => (int) $event->setting('otp_max_attempts'),
                'expires_at' => now()->addSeconds($ttl),
                'last_sent_at' => now(),
                'ip_address' => $ip,
            ]);
        });

        try {
            $html = View::make('emails.otp', [
                'event' => $event, 'code' => $code, 'minutes' => intdiv($ttl, 60),
            ])->render();
            $this->mailer->send($email, 'Your verification code - '.$event->title, $html);
        } catch (\Throwable $e) {
            $record->update(['invalidated_at' => now()]);
            // Deliberately log only the error, never the code
            Log::error('OTP email failed: '.$e->getMessage());
            throw new ServiceException('We could not send the verification email. Please try again shortly.', 502);
        }

        return ['expires_in' => $ttl, 'cooldown' => $cooldown];
    }

    public function verify(string $email, string $code): void
    {
        $email = strtolower(trim($email));

        DB::transaction(function () use ($email, $code) {
            $record = EmailVerification::where('email', $email)->latest('id')->lockForUpdate()->first();

            if (! $record || ! $record->isUsable()) {
                throw new ServiceException('This code has expired or is no longer valid. Please request a new one.', 422, ['expired' => true]);
            }

            $record->attempts++;

            if (! Hash::check($code, $record->code_hash)) {
                $remaining = $record->max_attempts - $record->attempts;
                if ($remaining <= 0) {
                    $record->invalidated_at = now();
                }
                $record->save();

                // Throwing would roll back the attempt counter, so return via a flag
                $this->failure = ['remaining' => max(0, $remaining)];

                return;
            }

            $record->consumed_at = now();
            $record->save();
            $this->failure = null;
        });

        if ($this->failure) {
            $r = $this->failure['remaining'];
            $this->failure = null;
            throw new ServiceException(
                $r > 0 ? "Incorrect code. {$r} attempt(s) remaining." : 'Too many incorrect attempts. Please request a new code.',
                422,
                ['remaining' => $r, 'expired' => $r <= 0]
            );
        }
    }

    private ?array $failure = null;
}
