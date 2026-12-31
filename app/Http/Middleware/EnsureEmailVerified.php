<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Customers must have passed email OTP verification before booking. */
class EnsureEmailVerified
{
    public function handle(Request $request, Closure $next)
    {
        $email = $request->session()->get('verified_email');
        $at = $request->session()->get('verified_at');

        if (! $email || ! $at || now()->timestamp - $at > 7200) {
            $request->session()->forget(['verified_email', 'verified_at']);

            return response()->json(['message' => 'Please verify your email address first.', 'code' => 'unverified'], 403);
        }

        return $next($request);
    }
}
