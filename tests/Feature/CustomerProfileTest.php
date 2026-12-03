<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_profile_page(): void
    {
        $this->get(route('customer.profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_customer_profile_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('customer.profile.edit'))
            ->assertForbidden();
    }

    public function test_customer_can_view_profile_page_and_header_link(): void
    {
        $customer = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'whatsapp' => '+6281234567890',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Informasi Akun')
            ->assertSee('Ubah Kata Sandi')
            ->assertSee('Siti Aminah')
            ->assertSee('siti@example.com')
            ->assertSee('+6281234567890')
            ->assertSee(route('customer.profile.edit'), false);
    }

    public function test_customer_can_update_profile_information(): void
    {
        $customer = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
            'whatsapp' => '+6281234567890',
        ]);

        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => '  Nama Baru  ',
                'email' => 'BARU@EXAMPLE.COM',
                'whatsapp' => '0812-9876-5432',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('profile_status');

        $customer->refresh();

        $this->assertSame('Nama Baru', $customer->name);
        $this->assertSame('baru@example.com', $customer->email);
        $this->assertSame('+6281298765432', $customer->whatsapp);
    }

    public function test_customer_can_keep_own_email_but_cannot_use_another_users_email(): void
    {
        $customer = User::factory()->create([
            'email' => 'milikku@example.com',
        ]);
        User::factory()->create([
            'email' => 'oranglain@example.com',
        ]);

        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => 'Tetap Milikku',
                'email' => 'milikku@example.com',
                'whatsapp' => '081234567890',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => 'Coba Duplikat',
                'email' => 'oranglain@example.com',
                'whatsapp' => '081234567890',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_customer_can_update_password_with_valid_current_password(): void
    {
        $customer = User::factory()->create([
            'password' => Hash::make('OldPassw0rd!@#'),
        ]);

        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'OldPassw0rd!@#',
                'password' => 'NewPassw0rd!@#',
                'password_confirmation' => 'NewPassw0rd!@#',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('password_status');

        $this->assertTrue(Hash::check('NewPassw0rd!@#', $customer->fresh()->password));
    }

    public function test_customer_cannot_update_password_with_wrong_current_password_or_weak_new_password(): void
    {
        $customer = User::factory()->create([
            'password' => Hash::make('OldPassw0rd!@#'),
        ]);

        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'SalahPassword!',
                'password' => 'NewPassw0rd!@#',
                'password_confirmation' => 'NewPassw0rd!@#',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'OldPassw0rd!@#',
                'password' => 'lemah',
                'password_confirmation' => 'lemah',
            ])
            ->assertSessionHasErrors('password');
    }
}
