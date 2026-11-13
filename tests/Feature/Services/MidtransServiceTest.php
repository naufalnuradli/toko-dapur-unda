<?php

namespace Tests\Feature\Services;

use App\Models\Order;
use App\Services\MidtransService;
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
}
