<?php

namespace App\Http\Middleware;

use App\Support\CustomerLoginRateLimiter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleCustomerLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = CustomerLoginRateLimiter::normalizeEmail($request->input('email'));
        $rateLimitKey = CustomerLoginRateLimiter::key($email, $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $secondsUntilRetry = RateLimiter::availableIn($rateLimitKey);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$secondsUntilRetry} detik.",
                ], 429)->header('Retry-After', (string) $secondsUntilRetry);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$secondsUntilRetry} detik.",
                ])
                ->withInput(['email' => $email]);
        }

        return $next($request);
    }
}
