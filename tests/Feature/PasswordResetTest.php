<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_forgot_password_link_and_status_alert(): void
    {
        $this->withSession(['status' => 'Password Anda berhasil diperbarui.'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa Password?')
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('Password Anda berhasil diperbarui.');
    }

    public function test_guest_can_view_forgot_password_and_reset_password_pages(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Password')
            ->assertSee('Kembali ke Halaman Login')
            ->assertSee('Kirim Tautan Reset Password');

        $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'pelanggan@gmail.com']))
            ->assertOk()
            ->assertSee('Reset Password')
            ->assertSee('value="sample-token"', false)
            ->assertSee('value="pelanggan@gmail.com"', false)
            ->assertSee('Simpan Password Baru');
    }

    public function test_authenticated_user_is_redirected_from_password_reset_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.request'))
            ->assertRedirect(route('home'));

        $this->actingAs($user)
            ->get(route('password.reset', ['token' => 'sample-token']))
            ->assertRedirect(route('home'));
    }

    public function test_forgot_password_rejects_unregistered_email_with_friendly_indonesian_message(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'tidak.terdaftar@gmail.com',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'Alamat email tersebut tidak terdaftar di sistem kami.',
            ]);
    }

    public function test_forgot_password_sends_indonesian_reset_notification_and_stores_token(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'name' => 'Siti Pelanggan',
            'email' => 'siti.pelanggan@gmail.com',
        ]);

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => '  SITI.PELANGGAN@GMAIL.COM ',
            ]);

        $response
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Tautan reset password telah dikirim ke alamat email Anda. Silakan periksa inbox atau folder spam Gmail Anda.');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'siti.pelanggan@gmail.com',
        ]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $mailMessage = $notification->toMail($user);

            return $mailMessage->subject === 'Reset Password Akun — Toko Dapur Unda'
                && $mailMessage->actionText === 'Reset Password Sekarang'
                && str_contains($mailMessage->actionUrl, '/reset-password/'.$notification->token);
        });
    }

    public function test_customer_can_reset_password_with_valid_token_and_login_with_new_password(): void
    {
        $user = User::factory()->create([
            'email' => 'budi.pelanggan@gmail.com',
            'password' => 'OldPassword!2026',
        ]);

        $token = Password::createToken($user);

        $response = $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => 'budi.pelanggan@gmail.com',
                'password' => 'NewPassword!2026',
                'password_confirmation' => 'NewPassword!2026',
            ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Password Anda berhasil diperbarui. Silakan masuk menggunakan password baru.');

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword!2026', $user->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', $user->email)->count());

        $this->post(route('login.store'), [
            'email' => 'budi.pelanggan@gmail.com',
            'password' => 'NewPassword!2026',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'rina.pelanggan@gmail.com',
            'password' => 'OldPassword!2026',
        ]);

        $response = $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => 'rina.pelanggan@gmail.com',
                'password' => 'NewPassword!2026',
                'password_confirmation' => 'NewPassword!2026',
            ]);

        $response
            ->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors([
                'email' => 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan ajukan permintaan reset password baru.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('OldPassword!2026', $user->password));
    }
}
