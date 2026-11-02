<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_renders_csrf_protected_accessible_fields(): void
    {
        $response = $this->get(route('register'));

        $response
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_registration_page_shows_requested_copy_placeholders_and_independent_password_toggles(): void
    {
        $response = $this->get(route('register'));

        $response
            ->assertOk()
            ->assertSee('<h1 id="register-title">Buat Akun</h1>', false)
            ->assertDontSee('Buat Akun Customer')
            ->assertSee('Daftar untuk melanjutkan pengalaman berbelanja roti favorit Anda.')
            ->assertDontSee('Bergabung bersama Dapur Unda')
            ->assertSee('placeholder="Masukkan nama lengkap"', false)
            ->assertSee('placeholder="username@gmail.com"', false)
            ->assertSee('placeholder="08xxxxxxxxxx"', false)
            ->assertSee('placeholder="Masukkan password"', false)
            ->assertSee('placeholder="Ulangi password"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false)
            ->assertSee('aria-label="Tampilkan password"', false)
            ->assertSee('data-visible="false"', false)
            ->assertSee('src="'.asset('js/customer-auth.js').'"', false);

        $this->assertSame(2, substr_count($response->getContent(), 'data-password-toggle'));
    }

    #[DataProvider('validWhatsAppFormats')]
    public function test_registration_saves_a_hashed_password_and_normalized_whatsapp(
        string $whatsapp,
        string $normalizedWhatsApp,
    ): void {
        $data = $this->validRegistrationData(['whatsapp' => $whatsapp]);

        $response = $this->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran berhasil. Silakan masuk dengan akun Anda.');
        $this->assertDatabaseHas('users', [
            'name' => 'Nopal Customer',
            'email' => 'nopal@example.test',
            'whatsapp' => $normalizedWhatsApp,
        ]);

        $user = User::query()->where('email', 'nopal@example.test')->firstOrFail();
        $this->assertNotSame($data['password'], $user->password);
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->assertGuest();
    }

    public static function validWhatsAppFormats(): array
    {
        return [
            'local prefix' => ['081234567890', '+6281234567890'],
            'international prefix without plus' => ['6281234567890', '+6281234567890'],
            'international prefix with plus' => ['+6281234567890', '+6281234567890'],
            'local prefix with separators' => ['0812-3456-7890', '+6281234567890'],
        ];
    }

    #[DataProvider('requiredRegistrationFields')]
    public function test_registration_rejects_missing_required_fields(string $field): void
    {
        $data = $this->validRegistrationData([$field => '']);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response->assertRedirect(route('register'))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('users', 0);
    }

    public static function requiredRegistrationFields(): array
    {
        return [
            'name' => ['name'],
            'email' => ['email'],
            'WhatsApp' => ['whatsapp'],
        ];
    }

    public function test_registration_rejects_an_email_that_is_already_registered(): void
    {
        User::factory()->create(['email' => 'nopal@example.test']);
        $data = $this->validRegistrationData();

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'email' => 'Email tersebut sudah terdaftar.',
            ]);
        $this->assertDatabaseCount('users', 1);
    }

    #[DataProvider('invalidWhatsAppNumbers')]
    public function test_registration_rejects_invalid_indonesian_mobile_numbers(string $whatsapp): void
    {
        $data = $this->validRegistrationData(['whatsapp' => $whatsapp]);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'whatsapp' => 'Masukkan nomor ponsel Indonesia yang valid, seperti 081234567890.',
            ]);
        $this->assertDatabaseCount('users', 0);
    }

    public static function invalidWhatsAppNumbers(): array
    {
        return [
            'landline prefix' => ['02123456789'],
            'unrecognized mobile prefix' => ['084123456789'],
            'too short' => ['08123'],
            'not numeric' => ['nomor telepon'],
            'foreign country prefix' => ['+14155552671'],
        ];
    }

    public function test_registration_rejects_a_password_confirmation_mismatch(): void
    {
        $data = $this->validRegistrationData([
            'password_confirmation' => 'DifferentPassword!2026',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password' => 'Konfirmasi password tidak cocok.',
            ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_missing_password_confirmation(): void
    {
        $data = $this->validRegistrationData();
        unset($data['password_confirmation']);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password_confirmation' => 'Konfirmasi password wajib diisi.',
            ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_passwords_that_do_not_meet_the_complexity_policy(): void
    {
        $data = $this->validRegistrationData([
            'password' => 'weakpassword123',
            'password_confirmation' => 'weakpassword123',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response->assertRedirect(route('register'))->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_passwords_longer_than_the_hashing_byte_limit(): void
    {
        $password = 'Aa1!'.str_repeat('😀', 20);
        $data = $this->validRegistrationData([
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), $data);

        $response
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password' => 'Password tidak boleh lebih dari 72 byte.',
            ]);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_ignores_untrusted_role_and_admin_fields(): void
    {
        $data = $this->validRegistrationData([
            'role' => 'admin',
            'is_admin' => true,
        ]);

        $response = $this->post(route('register.store'), $data);

        $response->assertRedirect(route('login'));
        $user = User::query()->where('email', 'nopal@example.test')->firstOrFail();
        $this->assertArrayNotHasKey('role', $user->getAttributes());
        $this->assertArrayNotHasKey('is_admin', $user->getAttributes());
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_form_escapes_old_input_and_does_not_refill_passwords(): void
    {
        $password = 'SecurePassword!2026';
        $data = $this->validRegistrationData([
            'name' => '<script>alert(1)</script>',
            'email' => 'not-an-email',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response = $this->from(route('register'))
            ->followingRedirects()
            ->post(route('register.store'), $data);

        $response
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('value="'.$password.'"', false);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_users_can_remain_without_a_whatsapp_number(): void
    {
        $user = User::factory()->create(['whatsapp' => null]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'whatsapp' => null,
        ]);
    }

    private function validRegistrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Nopal Customer',
            'email' => 'nopal@example.test',
            'whatsapp' => '081234567890',
            'password' => 'SecurePassword!2026',
            'password_confirmation' => 'SecurePassword!2026',
        ], $overrides);
    }
}
