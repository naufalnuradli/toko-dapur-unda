<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class CustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_orders_page(): void
    {
        $this->get(route('orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_only_sees_their_active_orders_by_default(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $activeOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $completedOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $otherOrder = $this->createOrder($otherCustomer);

        $activeOrder->items()->create($this->orderItem('Roti Aktif'));
        $completedOrder->items()->create($this->orderItem('Roti Riwayat'));
        $otherOrder->items()->create($this->orderItem('Roti Orang Lain'));

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pesanan Berjalan')
            ->assertSee('data-initial-tab="active"', false)
            ->assertSee('data-order-id="'.$activeOrder->id.'"', false)
            ->assertSee('Roti Aktif')
            ->assertDontSee('Roti Orang Lain');
    }

    public function test_customer_can_open_history_and_only_completed_orders_offer_review(): void
    {
        $customer = User::factory()->create();
        $completedOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $cancelledOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_STATUS_FAILED,
        ]);
        $expiredOrder = $this->createOrder($customer, [
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'payment_expires_at' => now()->subMinute(),
        ]);
        $completedOrder->items()->create($this->orderItem('Roti Selesai'));
        $cancelledOrder->items()->create($this->orderItem('Roti Batal'));
        $expiredOrder->items()->create($this->orderItem('Roti Kedaluwarsa'));

        $this->actingAs($customer)
            ->get(route('orders.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('data-initial-tab="history"', false)
            ->assertSee('Pesanan #'.$completedOrder->id)
            ->assertSee('Roti Selesai')
            ->assertSee(route('orders.reviews.store', $completedOrder), false)
            ->assertDontSee('Roti Batal')
            ->assertDontSee('Roti Kedaluwarsa')
            ->assertDontSee('Roti Orang Lain');
    }

    public function test_pending_qris_order_shows_the_continue_payment_action(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-1/qr-code',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Lanjut Bayar QRIS')
            ->assertSee(route('customer.orders.qris', $order), false);
    }

    public function test_customer_can_view_their_qris_page_and_other_users_receive_403(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = $this->createOrder($owner, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'midtrans_order_id' => 'DUNDA-99',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-99/qr-code',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($owner)
            ->get(route('customer.orders.qris', $order))
            ->assertOk()
            ->assertSee('du-qris-back-link', false)
            ->assertSee('Kembali ke Daftar Pesanan')
            ->assertDontSee('QRIS • Dapur Unda')
            ->assertSee('Pembayaran Instan')
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/trx-99/qr-code', false)
            ->assertSee(route('orders.download-qr', $order), false)
            ->assertSee('Unduh Kode QR')
            ->assertSee('QRIS-Dapur-Unda-' . $order->id . '.png', false)
            ->assertSee('Cek Status Pembayaran');

        $this->actingAs($otherUser)
            ->get(route('customer.orders.qris', $order))
            ->assertForbidden();
    }

    public function test_customer_can_download_qris_image_via_backend_proxy(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $otherUser = User::factory()->create(['role' => 'customer']);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/qris/trx-download/qr-code';
        $pngBytes = "\x89PNG\r\n\x1a\nfake-qris-png-content";

        $order = $this->createOrder($owner, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'midtrans_order_id' => 'DUNDA-DL-1',
            'qris_url' => $qrUrl,
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $orderWithoutQr = $this->createOrder($owner, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'qris_url' => null,
        ]);

        Http::fake([
            $qrUrl => Http::response($pngBytes, 200, ['Content-Type' => 'image/png']),
        ]);

        $response = $this->actingAs($owner)
            ->get(route('orders.download-qr', $order));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'attachment; filename="QRIS-Dapur-Unda-' . $order->id . '.png"');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertSame($pngBytes, $response->getContent());

        $this->actingAs($otherUser)
            ->get(route('orders.download-qr', $order))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('orders.download-qr', $orderWithoutQr))
            ->assertNotFound();
    }

    public function test_payment_status_endpoint_marks_order_paid_and_notifies_customer_and_admin_idempotently(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $otherUser = User::factory()->create(['role' => 'customer']);

        $order = $this->createOrder($customer, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'midtrans_order_id' => 'DUNDA-100',
            'qris_url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-100/qr-code',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($otherUser)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertForbidden();

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getTransactionStatus')
                ->once()
                ->with('DUNDA-100')
                ->andReturn([
                    'status_code' => '200',
                    'transaction_id' => 'trx-midtrans-100',
                    'order_id' => 'DUNDA-100',
                    'transaction_status' => 'settlement',
                    'fraud_status' => 'accept',
                ]);
        });

        $this->actingAs($customer)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID)
            ->assertJsonPath('order_status', Order::STATUS_AWAITING_PROCESSING);

        // Calling again when already paid should remain idempotent and not duplicate notifications.
        $this->actingAs($customer)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', true);

        $this->assertSame(1, Notification::query()
            ->where('order_id', $order->id)
            ->where('user_id', $customer->id)
            ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
            ->count());

        $this->assertSame(1, Notification::query()
            ->where('order_id', $order->id)
            ->where('user_id', $admin->id)
            ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
            ->count());
    }

    public function test_pending_bri_va_order_shows_the_continue_payment_action(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'va_number' => '8881000012345678',
            'va_bank' => 'bri',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Lanjut Bayar BRI VA')
            ->assertSee(route('customer.orders.va', $order), false);
    }

    public function test_customer_can_view_their_bri_va_page_and_other_users_receive_403(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = $this->createOrder($owner, [
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'midtrans_order_id' => 'DUNDA-199',
            'va_number' => '8881000099998888',
            'va_bank' => 'bri',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($owner)
            ->get(route('customer.orders.va', $order))
            ->assertOk()
            ->assertSee('8881000099998888')
            ->assertSee('Salin Nomor VA')
            ->assertSee('Cek Status Pembayaran');

        $this->actingAs($otherUser)
            ->get(route('customer.orders.va', $order))
            ->assertForbidden();
    }

    public function test_paid_bri_va_order_redirects_from_va_page_to_orders_index(): void
    {
        $owner = User::factory()->create();
        $order = $this->createOrder($owner, [
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'midtrans_order_id' => 'DUNDA-200',
            'va_number' => '8881000077776666',
            'va_bank' => 'bri',
        ]);

        $this->actingAs($owner)
            ->get(route('customer.orders.va', $order))
            ->assertRedirect(route('orders.index', ['new_order' => $order->id]));
    }

    public function test_payment_status_endpoint_marks_bri_va_order_paid_and_notifies_customer_and_admin_idempotently(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $order = $this->createOrder($customer, [
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'midtrans_order_id' => 'DUNDA-201',
            'va_number' => '8881000055554444',
            'va_bank' => 'bri',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getTransactionStatus')
                ->once()
                ->with('DUNDA-201')
                ->andReturn([
                    'status_code' => '200',
                    'transaction_id' => 'trx-midtrans-201',
                    'order_id' => 'DUNDA-201',
                    'transaction_status' => 'settlement',
                    'fraud_status' => 'accept',
                ]);
        });

        $this->actingAs($customer)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('payment_status', Order::PAYMENT_STATUS_PAID)
            ->assertJsonPath('order_status', Order::STATUS_AWAITING_PROCESSING);

        $this->actingAs($customer)
            ->getJson(route('customer.orders.payment-status', $order))
            ->assertOk()
            ->assertJsonPath('is_paid', true);

        $this->assertSame(1, Notification::query()
            ->where('order_id', $order->id)
            ->where('user_id', $customer->id)
            ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
            ->count());

        $this->assertSame(1, Notification::query()
            ->where('order_id', $order->id)
            ->where('user_id', $admin->id)
            ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
            ->count());
    }

    public function test_completed_order_owner_can_save_a_review(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $order->items()->create($this->orderItem('Roti Sobek Cokelat'));

        $response = $this->actingAs($customer)
            ->put(route('orders.reviews.store', $order), [
                'rating' => 5,
                'body' => 'Rotinya enak dan sangat lembut.',
            ]);

        $response
            ->assertRedirect(route('home').'#testimoni')
            ->assertSessionHas('success', 'Terima kasih! Ulasan Anda berhasil dikirim dan kini tampil di beranda.');

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'rating' => 5,
        ]);

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Terima kasih! Ulasan Anda berhasil dikirim dan kini tampil di beranda.')
            ->assertSee('Rotinya enak dan sangat lembut.');
    }

    public function test_home_testimonials_render_user_avatar_and_fallback_initials(): void
    {
        $userWithAvatar = User::factory()->create([
            'name' => 'Keizya Putri',
            'avatar' => 'avatars/keizya.jpg',
        ]);
        $orderWithAvatar = $this->createOrder($userWithAvatar, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $orderWithAvatar->items()->create($this->orderItem('Roti Sobek Keju'));
        $orderWithAvatar->review()->create([
            'user_id' => $userWithAvatar->id,
            'rating' => 5,
            'body' => 'Ulasan dengan foto profil.',
        ]);

        $userWithoutAvatar = User::factory()->create([
            'name' => 'Budi Santoso',
            'avatar' => null,
        ]);
        $orderWithoutAvatar = $this->createOrder($userWithoutAvatar, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $orderWithoutAvatar->items()->create($this->orderItem('Croissant Mentega'));
        $orderWithoutAvatar->review()->create([
            'user_id' => $userWithoutAvatar->id,
            'rating' => 5,
            'body' => 'Ulasan dengan inisial.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="du-review-avatar-img"', false)
            ->assertSee('storage/avatars/keizya.jpg')
            ->assertSee('Ulasan dengan foto profil.')
            ->assertSee('BS')
            ->assertSee('Ulasan dengan inisial.');
    }

    public function test_customer_cannot_review_another_customers_or_incomplete_order(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $completedOrder = $this->createOrder($owner, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $incompleteOrder = $this->createOrder($otherCustomer, [
            'order_status' => Order::STATUS_READY_FOR_PICKUP,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($otherCustomer)
            ->put(route('orders.reviews.store', $completedOrder), ['rating' => 5, 'body' => 'Ulasan tidak boleh tersimpan.'])
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->put(route('orders.reviews.store', $incompleteOrder), ['rating' => 5, 'body' => 'Ulasan tidak boleh tersimpan.'])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_customer_can_download_order_receipt_pdf_and_other_users_receive_403(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = $this->createOrder($owner, [
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 36000,
        ]);
        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Roti Sobek Cokelat',
            'unit_price' => 18000,
            'quantity' => 2,
            'subtotal' => 36000,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('orders.receipt', $order))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString("struk-{$order->id}.pdf", (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $this->actingAs($otherUser)
            ->get(route('orders.receipt', $order))
            ->assertForbidden();
    }

    public function test_receipt_pdf_view_renders_safely_when_product_relation_is_missing(): void
    {
        $owner = User::factory()->create(['name' => 'Siti Aminah']);
        $order = $this->createOrder($owner, [
            'customer_name' => 'Siti Aminah',
            'customer_whatsapp' => '081299998888',
            'payment_method' => 'bri_va',
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'total_amount' => 36000,
        ]);
        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Roti Sisir Mentega',
            'unit_price' => 18000,
            'quantity' => 2,
            'subtotal' => 36000,
        ]);
        $order->loadMissing(['items.product', 'user']);

        $html = view('customer.orders.receipt-pdf', ['order' => $order])->render();

        $this->assertStringContainsString('TOKO DAPUR UNDA', $html);
        $this->assertStringContainsString('0895-8063-15757', $html);
        $this->assertStringContainsString('Siti Aminah', $html);
        $this->assertStringContainsString('Ambil di Toko / Self-Pickup', $html);
        $this->assertStringContainsString('BRI Virtual Account', $html);
        $this->assertStringContainsString('LUNAS', $html);
        $this->assertStringContainsString('Roti Sisir Mentega', $html);
        $this->assertStringContainsString('Rp 36.000', $html);
    }

    public function test_clicking_completed_order_notifications_marks_as_read_and_redirects_to_order_detail(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $completedOrder = $this->createOrder($owner, [
            'order_status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
        $activeOrder = $this->createOrder($owner, [
            'order_status' => Order::STATUS_PACKAGED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $legacyCompletedNotification = Notification::query()->create([
            'user_id' => $owner->id,
            'order_id' => $completedOrder->id,
            'title' => "Pesanan #{$completedOrder->id} Selesai",
            'message' => 'Pesanan selesai.',
            'type' => Notification::TYPE_ORDER_COMPLETED,
            'action_url' => '/pesanan',
        ]);

        $earlierNotificationForCompletedOrder = Notification::query()->create([
            'user_id' => $owner->id,
            'order_id' => $completedOrder->id,
            'title' => "Pesanan #{$completedOrder->id} Sedang Dikemas",
            'message' => 'Pesanan sedang dikemas.',
            'type' => Notification::TYPE_ORDER_PACKED,
            'action_url' => '/pesanan',
        ]);

        $activeNotification = Notification::query()->create([
            'user_id' => $owner->id,
            'order_id' => $activeOrder->id,
            'title' => "Pesanan #{$activeOrder->id} Sedang Dikemas",
            'message' => 'Pesanan sedang dikemas.',
            'type' => Notification::TYPE_ORDER_PACKED,
            'action_url' => '/pesanan',
        ]);

        $nonOrderNotification = Notification::query()->create([
            'user_id' => $owner->id,
            'order_id' => null,
            'title' => 'Info Promo',
            'message' => 'Promo spesial minggu ini.',
            'type' => 'promo',
            'action_url' => '/profil',
        ]);

        $this->actingAs($otherCustomer)
            ->post(route('notifications.read', $legacyCompletedNotification))
            ->assertForbidden();

        $this->actingAs($otherCustomer)
            ->get(route('orders.show', $completedOrder))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('notifications.read', $legacyCompletedNotification))
            ->assertRedirect(route('orders.show', $completedOrder));
        $this->assertNotNull($legacyCompletedNotification->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read', $earlierNotificationForCompletedOrder))
            ->assertRedirect(route('orders.show', $completedOrder));
        $this->assertNotNull($earlierNotificationForCompletedOrder->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read', $activeNotification))
            ->assertRedirect('/pesanan');
        $this->assertNotNull($activeNotification->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('notifications.read', $nonOrderNotification))
            ->assertRedirect('/profil');
        $this->assertNotNull($nonOrderNotification->fresh()->read_at);
    }

    public function test_realtime_status_endpoint_requires_authentication_and_ownership(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = $this->createOrder($owner);

        $this->get(route('customer.orders.status-realtime', $order))
            ->assertRedirect(route('login'));

        $this->actingAs($otherCustomer)
            ->getJson(route('customer.orders.status-realtime', $order))
            ->assertForbidden();
    }

    public function test_realtime_status_endpoint_returns_expected_json_across_status_transitions(): void
    {
        $owner = User::factory()->create();
        $order = $this->createOrder($owner, [
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($owner)
            ->getJson(route('customer.orders.status-realtime', $order))
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_AWAITING_PROCESSING,
                'status_label' => 'Pesanan Masuk',
                'payment_status' => Order::PAYMENT_STATUS_PAID,
                'current_step' => 1,
                'is_final' => false,
            ])
            ->assertJsonStructure(['updated_at']);

        $order->update(['order_status' => Order::STATUS_PACKAGED]);

        $this->actingAs($owner)
            ->getJson(route('customer.orders.status-realtime', $order))
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PACKAGED,
                'status_label' => 'Sedang Dikemas',
                'current_step' => 2,
                'is_final' => false,
            ]);

        $order->update(['order_status' => Order::STATUS_COMPLETED]);

        $this->actingAs($owner)
            ->getJson(route('customer.orders.status-realtime', $order))
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_COMPLETED,
                'status_label' => 'Selesai',
                'current_step' => 4,
                'is_final' => true,
            ]);
    }

    /** @param array<string, mixed> $overrides */
    private function createOrder(User $customer, array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'cash',
            'order_status' => Order::STATUS_AWAITING_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_UNPAID,
            'total_amount' => 18000,
        ], $overrides));
    }

    /** @return array<string, int|string> */
    private function orderItem(string $productName): array
    {
        return [
            'product_name' => $productName,
            'unit_price' => 18000,
            'quantity' => 1,
            'subtotal' => 18000,
        ];
    }
}
