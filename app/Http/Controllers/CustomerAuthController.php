<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginCustomerRequest;
use App\Http\Requests\RegisterCustomerRequest;
use App\Models\Product;
use App\Models\User;
use App\Support\CustomerLoginRateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function loginForm(): View
    {
        return view('customer.auth.login', [
            'products' => Product::all(),
        ]);
    }

    public function login(LoginCustomerRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $rateLimitKey = CustomerLoginRateLimiter::key($email, $request->ip());

        if (! Auth::guard('web')->attempt($request->safe()->only(['email', 'password']))) {
            RateLimiter::hit($rateLimitKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->withInput(['email' => $email]);
        }

        $user = Auth::guard('web')->user();

        if ($user !== null && $user->role === 'customer' && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi Toko Dapur Unda.'])
                ->withInput(['email' => $email]);
        }

        $request->session()->regenerate();
        RateLimiter::clear($rateLimitKey);

        if ($user?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('home'));
    }

    public function create(): View
    {
        return view('customer.auth.register', [
            'products' => Product::all(),
        ]);
    }

    public function store(RegisterCustomerRequest $request): RedirectResponse
    {
        User::query()->create($request->safe()->only([
            'name',
            'email',
            'whatsapp',
            'password',
        ]));

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran berhasil. Silakan masuk dengan akun Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda berhasil keluar dari akun.');
    }
}
