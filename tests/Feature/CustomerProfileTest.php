<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function test_profile_page_shows_identity_summary_completed_orders_count_self_pickup_note_and_logout(): void
    {
        $customer = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'whatsapp' => '+6281234567890',
        ]);
        $otherCustomer = User::factory()->create();

        // 2 completed orders for this customer
        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 25000,
        ]);
        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 30000,
        ]);
        // Cancelled order for this customer (should not be counted as completed or active)
        Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_FAILED,
            'total_amount' => 15000,
        ]);
        // Completed order for another customer (should not be counted)
        Order::query()->create([
            'user_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'customer_whatsapp' => '+6281234567899',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 40000,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('SA')
            ->assertSee('Aktif')
            ->assertSee('Pesanan Selesai')
            ->assertSee('<span class="du-profile-activity-value">2</span>', false)
            ->assertSee('Lihat Riwayat Pesanan')
            ->assertDontSee('Lihat Pesanan Aktif')
            ->assertSee(route('orders.index'), false)
            ->assertSee(route('logout'), false)
            ->assertSee('Self-Pickup')
            ->assertSee('customer-profile.js', false)
            ->assertDontSee('Hapus Akun')
            ->assertDontSee('Nonaktifkan Akun')
            ->assertDontSee('Kode Pos')
            ->assertDontSee('Alamat Pengiriman');

        $response->assertSee('data-du-password-toggle="du-profile-current-password"', false);
        $response->assertSee('data-du-password-toggle="du-profile-new-password"', false);
        $response->assertSee('data-du-password-toggle="du-profile-password-confirmation"', false);
    }

    public function test_profile_page_shows_active_order_summary_when_customer_has_active_order(): void
    {
        $customer = User::factory()->create();

        $packagedOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_PACKAGED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 45000,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Pesanan Aktif')
            ->assertSee('#'.$packagedOrder->id)
            ->assertSee('Sedang Dikemas')
            ->assertSee('Lunas')
            ->assertSee('Rp 45.000')
            ->assertSee('Lihat Pesanan Aktif')
            ->assertDontSee('Lihat Riwayat Pesanan');

        $packagedOrder->update([
            'order_status' => Order::STATUS_COMPLETED,
        ]);

        $pendingOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'payment_expires_at' => now()->addHour(),
            'total_amount' => 75000,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee('Pesanan Aktif')
            ->assertSee('#'.$pendingOrder->id)
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Rp 75.000')
            ->assertSee('Lihat Pesanan Aktif');
    }

    public function test_customer_can_upload_and_replace_profile_avatar_and_see_it_in_profile_and_navbar(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create([
            'name' => 'Siti Aminah',
        ]);

        $firstImage = UploadedFile::fake()->image('foto-pertama.jpg', 300, 300);

        $this->actingAs($customer)
            ->patch(route('customer.profile.avatar'), [
                'avatar' => $firstImage,
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('avatar_status');

        $customer->refresh();
        $firstPath = $customer->avatar;

        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('avatars/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee($customer->avatar_url, false);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($customer->avatar_url, false);

        $secondImage = UploadedFile::fake()->image('foto-kedua.png', 400, 400);

        $this->actingAs($customer)
            ->patch(route('customer.profile.avatar'), [
                'avatar' => $secondImage,
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('avatar_status');

        $customer->refresh();
        $secondPath = $customer->avatar;

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_avatar_upload_rejects_non_image_and_oversized_files(): void
    {
        Storage::fake('public');

        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->patch(route('customer.profile.avatar'), [
                'avatar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('avatar');

        $this->actingAs($customer)
            ->patch(route('customer.profile.avatar'), [
                'avatar' => UploadedFile::fake()->image('besar.png')->size(2500),
            ])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($customer->fresh()->avatar);
    }
}
