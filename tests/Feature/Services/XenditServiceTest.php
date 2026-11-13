<?php

namespace Tests\Feature\Services;

use App\Models\Order;
use App\Models\User;
use App\Services\XenditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class XenditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_request_uses_basic_auth_and_sends_order_and_customer_details(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'invoice_url' => 'https://checkout.xendit.co/web/test-invoice',
            ]),
        ]);
        config()->set('services.xendit.secret_key', ' test-secret-key ');

        $customer = User::factory()->create(['email' => 'rani@example.test']);
        $order = $this->createOrder($customer);

        $invoiceUrl = (new XenditService)->createInvoice($order);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.xendit.co/v2/invoices'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-secret-key:'))
            && $request['external_id'] === 'order-'.$order->id.'-'.$order->created_at->timestamp
            && $request['amount'] === 36000
            && $request['payer_email'] === 'rani@example.test'
            && $request['customer']['given_names'] === 'Pelanggan Uji'
            && $request['customer']['mobile_number'] === '+6281234567890'
            && $request['success_redirect_url'] === route('checkout.show', [
                'order' => $order->id,
                'payment' => 'success',
            ])
            && $request['failure_redirect_url'] === route('checkout.show', [
                'order' => $order->id,
                'payment' => 'failure',
            ])
        );
        $this->assertSame('https://checkout.xendit.co/web/test-invoice', $invoiceUrl);
    }

    public function test_invoice_request_throws_when_xendit_returns_an_error(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response(['message' => 'Invalid API key'], 401),
        ]);
        config()->set('services.xendit.secret_key', 'test-secret-key');
        $order = $this->createOrder(User::factory()->create());

        $this->expectException(RequestException::class);

        (new XenditService)->createInvoice($order);
    }

    public function test_invoice_request_rejects_non_xendit_invoice_urls(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'invoice_url' => 'https://attacker.example.test/pay',
            ]),
        ]);
        config()->set('services.xendit.secret_key', 'test-secret-key');
        $order = $this->createOrder(User::factory()->create());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Xendit did not return a valid invoice URL.');

        (new XenditService)->createInvoice($order);
    }

    private function createOrder(User $customer): Order
    {
        return Order::query()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '+6281234567890',
            'pickup_date' => now()->toDateString(),
            'pickup_opens_at' => '07:00:00',
            'pickup_closes_at' => '20:00:00',
            'payment_method' => 'qris',
            'order_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'total_amount' => 36000,
            'payment_expires_at' => now()->addMinutes(15),
        ]);
    }
}
