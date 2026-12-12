<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_customer_cannot_access_admin_profile(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->get(route('admin.profile.edit'))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('admin.profile.edit'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->put(route('admin.profile.update'), [
                'name' => 'Test',
                'email' => 'test@example.test',
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->put(route('admin.profile.password'), [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_profile_page_with_operational_stats(): void
    {
        $admin = User::factory()->create([
            'name' => 'Unda Utama',
            'email' => 'admin@dapurunda.test',
            'role' => 'admin',
        ]);

        Product::query()->create([
            'name' => 'Rendang Daging',
            'slug' => 'rendang-daging',
            'price' => 45000,
            'stock' => 10,
            'category' => 'Lauk',
        ]);

        Product::query()->create([
            'name' => 'Sambal Roa',
            'slug' => 'sambal-roa',
            'price' => 25000,
            'stock' => 0,
            'category' => 'Sambal',
        ]);

        $customer = User::factory()->create(['role' => 'customer']);

        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '09:00',
            'pickup_closes_at' => '17:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 45000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('Profil & Pengaturan Akun Admin')
            ->assertSee('Unda Utama')
            ->assertSee('admin@dapurunda.test')
            ->assertSee('Administrator Toko');
    }

    public function test_admin_can_update_profile_and_manage_avatar(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Admin Lama',
            'email' => 'lama@dapurunda.test',
            'role' => 'admin',
        ]);

        $otherUser = User::factory()->create([
            'email' => 'dipakai@dapurunda.test',
        ]);

        // Duplicate email rejected
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'email' => $otherUser->email,
            ])
            ->assertSessionHasErrors('email');

        // Upload avatar + update details
        $firstAvatar = UploadedFile::fake()->image('avatar1.png', 200, 200);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'email' => 'baru@dapurunda.test',
                'whatsapp' => '081234567890',
                'avatar' => $firstAvatar,
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('baru@dapurunda.test', $admin->email);
        $this->assertSame('+6281234567890', $admin->whatsapp);
        $this->assertNotNull($admin->avatar);
        Storage::disk('public')->assertExists($admin->avatar);

        $oldAvatarPath = $admin->avatar;

        // Replace avatar deletes old file
        $secondAvatar = UploadedFile::fake()->image('avatar2.jpg', 200, 200);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'email' => 'baru@dapurunda.test',
                'avatar' => $secondAvatar,
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertNotSame($oldAvatarPath, $admin->avatar);
        Storage::disk('public')->assertMissing($oldAvatarPath);
        Storage::disk('public')->assertExists($admin->avatar);

        $currentAvatarPath = $admin->avatar;

        // Remove avatar resets to null and deletes file
        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'name' => 'Admin Baru',
                'email' => 'baru@dapurunda.test',
                'remove_avatar' => '1',
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $admin->refresh();
        $this->assertNull($admin->avatar);
        Storage::disk('public')->assertMissing($currentAvatarPath);
    }

    public function test_admin_must_provide_valid_current_password_to_change_password(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('PasswordLama123!'),
        ]);

        // Wrong current_password
        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'SalahBanget123!',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertSessionHasErrors('current_password');

        // Valid current_password
        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'PasswordLama123!',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('PasswordBaru123!', $admin->password));
    }
}
