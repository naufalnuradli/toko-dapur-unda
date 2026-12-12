<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_search_and_filter_customers_while_non_admins_are_rejected(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@dapurunda.test',
            'role' => 'admin',
        ]);

        $activeCustomer = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@example.test',
            'whatsapp' => '+6281234567890',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $inactiveCustomer = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'whatsapp' => '+6285298765432',
            'role' => 'customer',
            'is_active' => false,
        ]);

        // Guest is redirected to login
        $this->get(route('admin.customers.index'))
            ->assertRedirect(route('login'));

        // Customer gets 403
        $this->actingAs($activeCustomer)
            ->get(route('admin.customers.index'))
            ->assertForbidden();

        // Admin sees customers, NOT admin accounts
        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Budi Santoso')
            ->assertDontSee('admin@dapurunda.test');

        // Search by name / email / whatsapp
        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => 'Siti']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => '085298765432']))
            ->assertOk()
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['search' => '85298765432']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        // Filter by status
        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        // Accessing an admin user via /admin/customers/{admin} aborts with 404
        $this->actingAs($admin)
            ->get(route('admin.customers.show', $admin))
            ->assertNotFound();
    }

    public function test_admin_can_view_customer_detail_with_order_activity_and_whatsapp_shortcut(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina@example.test',
            'whatsapp' => '+6281211112222',
            'role' => 'customer',
        ]);

        $completedOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '09:00',
            'pickup_closes_at' => '17:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 75000,
        ]);

        $activeOrder = Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => $customer->whatsapp,
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '09:00',
            'pickup_closes_at' => '17:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_PACKAGED,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 50000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Rina Kartika')
            ->assertSee('https://wa.me/6281211112222', false)
            ->assertSee('1 pesanan')
            ->assertSee('Rp 75.000')
            ->assertSee('Pesanan Aktif Saat Ini')
            ->assertSee(route('admin.orders.show', $activeOrder), false)
            ->assertSee(route('admin.orders.show', $completedOrder), false);
    }

    public function test_admin_can_update_customer_basic_info_with_unique_email_and_whatsapp_normalization(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherCustomer = User::factory()->create([
            'email' => 'other@example.test',
            'role' => 'customer',
        ]);
        $customer = User::factory()->create([
            'name' => 'Dewi Lestari',
            'email' => 'dewi@example.test',
            'whatsapp' => '+6281200001111',
            'role' => 'customer',
        ]);

        // Reject duplicate email belonging to another user
        $this->actingAs($admin)
            ->from(route('admin.customers.show', $customer))
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Dewi Lestari',
                'email' => $otherCustomer->email,
                'whatsapp' => '081234567890',
            ])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHasErrors('email');

        // Allow updating with normalized whatsapp & new unique email
        $this->actingAs($admin)
            ->from(route('admin.customers.show', $customer))
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Dewi Maharani',
                'email' => 'DEWI.BARU@EXAMPLE.TEST',
                'whatsapp' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('status');

        $customer->refresh();

        $this->assertSame('Dewi Maharani', $customer->name);
        $this->assertSame('dewi.baru@example.test', $customer->email);
        $this->assertSame('+6281234567890', $customer->whatsapp);
    }

    public function test_admin_can_toggle_customer_status_and_deactivated_customer_cannot_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'email' => 'aktif@example.test',
            'password' => Hash::make('SecretPass!2026'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Deactivate customer
        $this->actingAs($admin)
            ->from(route('admin.customers.index'))
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('status');

        $this->assertFalse($customer->fresh()->is_active);

        // Logout admin and try logging in as deactivated customer
        auth()->logout();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'aktif@example.test',
                'password' => 'SecretPass!2026',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Akun Anda telah dinonaktifkan oleh admin. Silakan hubungi Toko Dapur Unda.',
            ]);

        $this->assertGuest();

        // Reactivate customer and verify login succeeds again
        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-status', $customer))
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->is_active);

        auth()->logout();

        $this->post(route('login.store'), [
            'email' => 'aktif@example.test',
            'password' => 'SecretPass!2026',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_can_reset_customer_password_and_customer_can_login_with_new_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => Hash::make('OldPassword!2026'),
            'role' => 'customer',
        ]);

        // Validation: too short & unconfirmed
        $this->actingAs($admin)
            ->from(route('admin.customers.show', $customer))
            ->patch(route('admin.customers.reset-password', $customer), [
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHasErrors('password');

        // Valid reset
        $this->actingAs($admin)
            ->from(route('admin.customers.show', $customer))
            ->patch(route('admin.customers.reset-password', $customer), [
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('admin.customers.show', $customer))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPassword123', $customer->fresh()->password));

        auth()->logout();

        $this->post(route('login.store'), [
            'email' => 'reset@example.test',
            'password' => 'NewPassword123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
    }
}
