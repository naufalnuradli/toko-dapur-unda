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

        $intendedUrl = $request->session()->pull('url.intended');

        if ($this->isSafeIntendedUrl($intendedUrl, $request) && ! $this->isAdminPath($intendedUrl)) {
            return redirect()->to($intendedUrl);
        }

        return redirect()->route('home');
    }

    private function isAdminPath(string $url): bool
    {
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?? ''));

        return $path === '/admin' || str_starts_with($path, '/admin/');
    }

    private function isSafeIntendedUrl(mixed $url, Request $request): bool
    {
        if (! is_string($url) || $url === '' || preg_match('/[\r\n\0]/', $url) === 1) {
            return false;
        }

        if (preg_match('#^/(?![/\\\\])#', $url) === 1) {
            return true;
        }

        $parsed = parse_url($url);
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        $targetHost = strtolower((string) ($parsed['host'] ?? ''));
        if ($targetHost === '') {
            return false;
        }

        $allowedHosts = array_filter([
            strtolower($request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ], static fn (string $host): bool => $host !== '');

        return in_array($targetHost, $allowedHosts, true);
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
