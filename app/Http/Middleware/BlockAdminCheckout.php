<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockAdminCheckout
{
    /**
     * Prevent admin accounts from accessing cart or checkout endpoints.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role === 'admin') {
            $message = 'Akun admin tidak dapat melakukan pemesanan.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()
                ->route('admin.dashboard')
                ->with('warning', $message);
        }

        return $next($request);
    }
}
