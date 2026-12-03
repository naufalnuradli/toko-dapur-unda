<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('customer.profile', [
            'user' => $request->user(),
            'products' => Product::all(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $normalized = [];

        foreach (['name', 'email', 'whatsapp'] as $field) {
            $value = $request->input($field);

            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            if ($field === 'name') {
                $normalized[$field] = $value;
            } elseif ($field === 'email') {
                $normalized[$field] = mb_strtolower($value);
            } else {
                $phoneNumber = preg_replace('/[\s().-]+/', '', $value);

                if (is_string($phoneNumber)) {
                    if (str_starts_with($phoneNumber, '08')) {
                        $phoneNumber = '+62'.substr($phoneNumber, 1);
                    } elseif (str_starts_with($phoneNumber, '628')) {
                        $phoneNumber = '+'.$phoneNumber;
                    }

                    $normalized[$field] = $phoneNumber;
                }
            }
        }

        if ($normalized !== []) {
            $request->merge($normalized);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'whatsapp' => [
                'required',
                'string',
                'max:16',
                'regex:/^\+628(?:1[1-9]|2[1-3]|3[1-8]|5[1-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/D',
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Masukkan nomor ponsel Indonesia yang valid, seperti 081234567890.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'],
        ]);

        return redirect()
            ->route('customer.profile.edit')
            ->with('profile_status', 'Informasi akun Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)->max(72)->mixedCase()->numbers()->symbols(),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Password tidak boleh lebih dari 72 byte.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password_confirmation.required' => 'Konfirmasi kata sandi baru wajib diisi.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('customer.profile.edit')
            ->with('password_status', 'Kata sandi Anda berhasil diperbarui.');
    }
}
