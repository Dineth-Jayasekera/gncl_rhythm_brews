<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    public function send(Request $request, EmailOtpService $otp)
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);
        $event = Event::current();

        if ($reason = $event?->bookingClosedReason()) {
            return response()->json(['message' => $reason], 403);
        }

        $result = $otp->send($event, $data['email'], $request->ip());

        // The code itself is never returned to the browser
        return response()->json(['message' => 'A 6-digit verification code has been sent to your email.'] + $result);
    }

    public function verify(Request $request, EmailOtpService $otp)
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'code' => ['required', 'digits:6'],
        ]);

        $otp->verify($data['email'], $data['code']);

        $request->session()->regenerate();
        $request->session()->put(['verified_email' => strtolower($data['email']), 'verified_at' => now()->timestamp]);

        return response()->json(['message' => 'Email verified.', 'email' => strtolower($data['email']), 'csrf' => csrf_token()]);
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['verified_email', 'verified_at', 'pending_reference']);

        return response()->json(['message' => 'Signed out.']);
    }
}
