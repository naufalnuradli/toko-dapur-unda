<?php

namespace Tests\Feature\Services;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Http;
use Midtrans\Config;
use Midtrans\MT_Tests;
use RuntimeException;
use Tests\TestCase;

class MidtransServiceTest extends TestCase
{
    public function test_snap_request_uses_configured_sandbox_server_key_for_basic_auth(): void
    {
        require_once base_path('vendor/midtrans/midtrans-php/tests/MT_Tests.php');

        $originalConfig = [
            'server_key' => Config::$serverKey,
            'client_key' => Config::$clientKey,
            'is_production' => Config::$isProduction,
            'is_sanitized' => Config::$isSanitized,
            'is_3ds' => Config::$is3ds,
            'curl_options' => Config::$curlOptions,
            'payment_idempotency_key' => Config::$paymentIdempotencyKey,
        ];

        config()->set('services.midtrans.server_key', ' test-server-key ');
        config()->set('services.midtrans.client_key', ' test-client-key ');
        config()->set('services.midtrans.is_production', 'false');

        MT_Tests::reset();
        MT_Tests::$stubHttp = true;
        MT_Tests::$stubHttpResponse = '{"token":"snap-test-token"}';

        $order = new Order([
            'customer_name' => 'Pelanggan Uji',
            'customer_whatsapp' => '+6281234567890',
            'payment_method' => 'qris',
            'total_amount' => 18000,
            'midtrans_order_id' => 'DUNDA-123',
            'payment_expires_at' => now()->addMinutes(15),
        ]);
        $order->id = 123;
        $order->created_at = now();

        try {
            $token = (new MidtransService)->createSnapToken($order);
            $request = MT_Tests::$lastHttpRequest;
            $configuredClientKey = Config::$clientKey;
            $cleanedCurlOptions = Config::$curlOptions;
            $cleanedPaymentIdempotencyKey = Config::$paymentIdempotencyKey;
        } finally {
            MT_Tests::reset();
            Config::$serverKey = $originalConfig['server_key'];
            Config::$clientKey = $originalConfig['client_key'];
            Config::$isProduction = $originalConfig['is_production'];
            Config::$isSanitized = $originalConfig['is_sanitized'];
            Config::$is3ds = $originalConfig['is_3ds'];
            Config::$curlOptions = $originalConfig['curl_options'];
            Config::$paymentIdempotencyKey = $originalConfig['payment_idempotency_key'];
        }

        $headers = $request['curl'][CURLOPT_HTTPHEADER];

        $this->assertSame('snap-test-token', $token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions', $request['url']);
        $this->assertContains('Authorization: Basic '.base64_encode('test-server-key:'), $headers);
        $this->assertContains('Idempotency-Key: checkout-123', $headers);
        $this->assertSame('test-client-key', $configuredClientKey);
        $this->assertSame([], $cleanedCurlOptions);
        $this->assertNull($cleanedPaymentIdempotencyKey);
    }

    public function test_snap_request_rejects_missing_configured_credentials(): void
    {
        config()->set('services.midtrans.server_key', null);
        config()->set('services.midtrans.client_key', null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Midtrans credentials are missing.');

        (new MidtransService)->createSnapToken(new Order);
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
