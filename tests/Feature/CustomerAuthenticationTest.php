<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_form_and_authentication_links(): void
    {
        $response = $this->get(route('login'));

        $response
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('placeholder="username@gmail.com"', false)
            ->assertSee('placeholder="Masukkan password"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('aria-label="Tampilkan password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertDontSee('AKUN CUSTOMER')
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_authenticated_customer_is_redirected_away_from_login_and_registration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('home'));

        $this->get(route('register'))
            ->assertRedirect(route('home'));
    }

    public function test_authenticated_admin_is_redirected_to_admin_dashboard_from_login_and_registration(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('register'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_is_redirected_directly_to_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('AdminPassword!2026'),
        ]);

        $response = $this->from(route('login'))
            ->withSession(['url.intended' => route('home')])
            ->post(route('login.store'), [
                'email' => 'admin@example.test',
                'password' => 'AdminPassword!2026',
            ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_login_requires_an_email_and_password(): void
    {
        $response = $this->from(route('login'))
            ->post(route('login.store'), []);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_customer_can_login_with_a_normalized_email_and_session_id_is_regenerated(): void
    {
        $user = $this->createCustomer();
        $this->withSession(['_token' => 'previous-token']);
        $previousSessionId = $this->app['session']->driver()->getId();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => '  CUSTOMER@EXAMPLE.TEST ',
            'password' => 'CorrectPassword!2026',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($previousSessionId, $response->getSession()->getId());
    }

    public function test_wrong_password_is_rejected_with_a_generic_error(): void
    {
        $this->createCustomer();

        $response = $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'WrongPassword!2026',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        $this->assertGuest();
    }

    public function test_unknown_email_is_rejected_with_the_same_generic_error(): void
    {
        $response = $this->postLogin([
            'email' => 'unknown@example.test',
            'password' => 'WrongPassword!2026',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        $this->assertGuest();
    }

    public function test_login_throttles_after_five_failed_attempts_for_the_same_email_and_ip(): void
    {
        $credentials = [
            'email' => 'customer@example.test',
            'password' => 'WrongPassword!2026',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $attemptCredentials = $credentials;
            $attemptCredentials['email'] = $attempt % 2 === 0
                ? ' CUSTOMER@EXAMPLE.TEST '
                : 'customer@example.test';

            $this->postLogin($attemptCredentials, '192.0.2.10')
                ->assertSessionHasErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ]);
        }

        $this->from(route('login'))
            ->followingRedirects()
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post(route('login.store'), $credentials)
            ->assertOk()
            ->assertSee('Terlalu banyak percobaan masuk.');
    }

    public function test_successful_login_clears_the_failed_attempt_limit(): void
    {
        $this->createCustomer();
        $credentials = [
            'email' => 'customer@example.test',
            'password' => 'WrongPassword!2026',
        ];

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postLogin($credentials, '192.0.2.11')
                ->assertSessionHasErrors('email');
        }

        $this->postLogin([
            'email' => 'CUSTOMER@example.test',
            'password' => 'CorrectPassword!2026',
        ], '192.0.2.11')
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postLogin($credentials, '192.0.2.11')
                ->assertSessionHasErrors([
                    'email' => 'Email atau password tidak sesuai.',
                ]);
        }
    }

    public function test_failed_attempts_do_not_lock_the_same_email_from_a_different_ip(): void
    {
        $user = $this->createCustomer();
        $invalidCredentials = [
            'email' => 'customer@example.test',
            'password' => 'WrongPassword!2026',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postLogin($invalidCredentials, '192.0.2.12')
                ->assertSessionHasErrors('email');
        }

        $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'CorrectPassword!2026',
        ], '192.0.2.13')
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_failed_attempts_for_another_email_do_not_share_the_same_ip_limit(): void
    {
        $otherUser = User::factory()->create([
            'email' => 'other-customer@example.test',
            'password' => Hash::make('OtherPassword!2026'),
        ]);
        $invalidCredentials = [
            'email' => 'customer@example.test',
            'password' => 'WrongPassword!2026',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postLogin($invalidCredentials, '192.0.2.14')
                ->assertSessionHasErrors('email');
        }

        $this->postLogin([
            'email' => 'other-customer@example.test',
            'password' => 'OtherPassword!2026',
        ], '192.0.2.14')
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($otherUser, 'web');
    }

    public function test_login_does_not_redirect_to_an_untrusted_external_intended_url(): void
    {
        $this->createCustomer();
        $this->withSession(['url.intended' => 'https://untrusted.example/']);

        $response = $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'CorrectPassword!2026',
        ]);

        $response
            ->assertRedirect(route('home'))
            ->assertSessionMissing('url.intended');
        $this->assertAuthenticated();
    }

    public function test_customer_logging_in_after_visiting_admin_route_is_redirected_to_home_instead_of_403(): void
    {
        $user = $this->createCustomer();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $response = $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'CorrectPassword!2026',
        ]);

        $response
            ->assertRedirect(route('home'))
            ->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($user, 'web');

        $this->get(route('home'))->assertOk();
    }

    public function test_customer_logging_in_with_nested_admin_intended_url_is_redirected_to_home(): void
    {
        $user = $this->createCustomer();
        $this->withSession(['url.intended' => route('admin.orders.index')]);

        $response = $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'CorrectPassword!2026',
        ]);

        $response
            ->assertRedirect(route('home'))
            ->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_customer_logging_in_with_valid_customer_intended_url_is_redirected_there(): void
    {
        $user = $this->createCustomer();
        $this->withSession(['url.intended' => route('orders.index')]);

        $response = $this->postLogin([
            'email' => 'customer@example.test',
            'password' => 'CorrectPassword!2026',
        ]);

        $response
            ->assertRedirect(route('orders.index'))
            ->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_password_is_not_refilled_after_failed_login(): void
    {
        $password = 'WrongPassword!2026';
        $response = $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), [
                'email' => 'unknown@example.test',
                'password' => $password,
            ]);

        $response
            ->assertOk()
            ->assertDontSee('value="'.$password.'"', false);
        $this->assertArrayNotHasKey('password', session('_old_input', []));
    }

    public function test_customer_can_logout_and_session_is_invalidated_with_a_new_csrf_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession([
            '_token' => 'previous-token',
            'session-marker' => 'must be removed',
        ]);
        $previousSessionId = $this->app['session']->driver()->getId();

        $response = $this->post(route('logout'));

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda berhasil keluar dari akun.')
            ->assertSessionMissing('session-marker');
        $this->assertGuest();
        $this->assertNotSame($previousSessionId, $response->getSession()->getId());
        $this->assertNotSame('previous-token', $response->getSession()->token());
    }

    public function test_guest_cannot_logout_and_logout_get_route_does_not_exist(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/logout')->assertMethodNotAllowed();
    }

    public function test_header_displays_customer_name_and_post_logout_form_when_authenticated(): void
    {
        $user = User::factory()->create(['name' => 'Customer Terautentikasi']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Customer Terautentikasi')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('Sarah Azzahra');
    }

    public function test_header_displays_login_and_registration_links_for_guests(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false);
    }

    public function test_registration_still_does_not_authenticate_the_new_customer(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Customer Baru',
            'email' => 'new-customer@example.test',
            'whatsapp' => '081234567890',
            'password' => 'SecurePassword!2026',
            'password_confirmation' => 'SecurePassword!2026',
        ]);

        $response
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function createCustomer(): User
    {
        return User::factory()->create([
            'email' => 'customer@example.test',
            'password' => Hash::make('CorrectPassword!2026'),
        ]);
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function postLogin(array $credentials, string $ip = '192.0.2.10')
    {
        return $this->from(route('login'))
            ->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login.store'), $credentials);
    }
}
