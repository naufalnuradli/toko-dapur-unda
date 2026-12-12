<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $admin = $request->user();

        $words = preg_split('/\s+/u', trim((string) $admin->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        $today = CarbonImmutable::now('Asia/Jakarta');
        $startOfDay = $today->startOfDay()->utc();
        $startOfNextDay = $today->addDay()->startOfDay()->utc();

        $activeProductsCount = Product::query()->where('stock', '>', 0)->count();
        $todayOrdersCount = Order::query()
            ->where('created_at', '>=', $startOfDay)
            ->where('created_at', '<', $startOfNextDay)
            ->count();
        $completedOrdersCount = Order::query()
            ->where('order_status', Order::STATUS_COMPLETED)
            ->count();

        return view('admin.profile.edit', [
            'admin' => $admin,
            'adminInitials' => $initials !== '' ? $initials : 'AD',
            'activeProductsCount' => $activeProductsCount,
            'todayOrdersCount' => $todayOrdersCount,
            'completedOrdersCount' => $completedOrdersCount,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user();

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
            } elseif ($value === '') {
                $normalized[$field] = null;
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
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'whatsapp' => [
                'nullable',
                'string',
                'max:16',
                'regex:/^\+628(?:1[1-9]|2[1-3]|3[1-8]|5[1-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/D',
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'whatsapp.regex' => 'Masukkan nomor WhatsApp Indonesia yang valid (contoh: 081234567890).',
            'avatar.image' => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $avatarPath = $admin->avatar;

        if ($request->hasFile('avatar')) {
            $newPath = $request->file('avatar')->store('avatars', 'public');

            if ($admin->avatar && Storage::disk('public')->exists($admin->avatar)) {
                Storage::disk('public')->delete($admin->avatar);
            }

            $avatarPath = $newPath;
        } elseif ($request->boolean('remove_avatar')) {
            if ($admin->avatar && Storage::disk('public')->exists($admin->avatar)) {
                Storage::disk('public')->delete($admin->avatar);
            }

            $avatarPath = null;
        }

        $admin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp' => $validated['whatsapp'] ?? null,
            'avatar' => $avatarPath,
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->max(72)],
            'password_confirmation' => ['required', 'string'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.max' => 'Password baru maksimal 72 karakter.',
            'password_confirmation.required' => 'Konfirmasi password baru wajib diisi.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Password akun admin berhasil diperbarui.');
    }
}
