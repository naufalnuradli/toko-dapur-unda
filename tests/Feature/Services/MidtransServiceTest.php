<?php

namespace Tests\Feature\Services;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class MidtransServiceTest extends TestCase
{
    public function test_core_api_charge_rejects_missing_server_key(): void
    {
        config()->set('services.midtrans.server_key', null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Midtrans credentials are missing.');

        (new MidtransService)->createQrisCharge(new Order);
    }

    public function test_create_qris_charge_posts_to_sandbox_core_api_and_extracts_qr_url(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'trx-qris-123',
                'order_id' => 'DUNDA-42',
                'gross_amount' => '18000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => '000201010212...',
                'expiry_time' => '2026-12-09 23:30:00',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-123/qr-code',
                    ],
                ],
            ], 201),
        ]);

        $order = new Order([
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '+6281234567890',
            'payment_method' => 'qris',
            'total_amount' => 18000,
            'midtrans_order_id' => 'DUNDA-42',
        ]);
        $order->id = 42;

        $result = (new MidtransService)->createQrisCharge($order);

        $this->assertSame('trx-qris-123', $result['transaction_id']);
        $this->assertSame('DUNDA-42', $result['order_id']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-qris-123/qr-code', $result['qr_url']);
        $this->assertSame('000201010212...', $result['qr_string']);
        $this->assertSame('2026-12-09 23:30:00', $result['expiry_time']);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $request['payment_type'] === 'qris'
                && $request['qris']['acquirer'] === 'airpay shopee'
                && $request['transaction_details']['order_id'] === 'DUNDA-42'
                && $request['transaction_details']['gross_amount'] === 18000;
        });
    }

    public function test_get_transaction_status_queries_midtrans_status_endpoint(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/DUNDA-42/status' => Http::response([
                'status_code' => '200',
                'transaction_id' => 'trx-qris-123',
                'order_id' => 'DUNDA-42',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $status = (new MidtransService)->getTransactionStatus('DUNDA-42');

        $this->assertSame('settlement', $status['transaction_status']);
        $this->assertSame('DUNDA-42', $status['order_id']);
    }

    public function test_create_bri_va_charge_posts_to_sandbox_core_api_and_extracts_va_number(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Bank Transfer transaction is created',
                'transaction_id' => 'trx-va-123',
                'order_id' => 'DUNDA-55',
                'gross_amount' => '25000.00',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'pending',
                'va_numbers' => [
                    [
                        'bank' => 'bri',
                        'va_number' => '8881000012345678',
                    ],
                ],
                'expiry_time' => '2026-12-09 23:45:00',
            ], 201),
        ]);

        $order = new Order([
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '+6281234567890',
            'payment_method' => 'bri_va',
            'total_amount' => 25000,
            'midtrans_order_id' => 'DUNDA-55',
        ]);
        $order->id = 55;

        $result = (new MidtransService)->createBriVaCharge($order);

        $this->assertSame('trx-va-123', $result['transaction_id']);
        $this->assertSame('DUNDA-55', $result['order_id']);
        $this->assertSame('8881000012345678', $result['va_number']);
        $this->assertSame('bri', $result['bank']);
        $this->assertSame('2026-12-09 23:45:00', $result['expiry_time']);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $request['payment_type'] === 'bank_transfer'
                && $request['bank_transfer']['bank'] === 'bri'
                && $request['transaction_details']['order_id'] === 'DUNDA-55'
                && $request['transaction_details']['gross_amount'] === 25000;
        });
    }

    public function test_create_bri_va_charge_falls_back_to_permata_va_number(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Bank Transfer transaction is created',
                'transaction_id' => 'trx-va-124',
                'order_id' => 'DUNDA-56',
                'permata_va_number' => '8528000012345678',
                'expiry_time' => '2026-12-09 23:45:00',
            ], 201),
        ]);

        $order = new Order([
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '+6281234567890',
            'payment_method' => 'bri_va',
            'total_amount' => 25000,
            'midtrans_order_id' => 'DUNDA-56',
        ]);
        $order->id = 56;

        $result = (new MidtransService)->createBriVaCharge($order);

        $this->assertSame('8528000012345678', $result['va_number']);
        $this->assertSame('bri', $result['bank']);
    }
}
