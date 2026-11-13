<?php

namespace App\Services;

use App\Models\Order;
use Midtrans\Config;
use Midtrans\Snap;
use RuntimeException;

class MidtransService
{
    public function createSnapToken(Order $order): string
    {
        $serverKey = config('services.midtrans.server_key');
        $clientKey = config('services.midtrans.client_key');
        $isProduction = filter_var(
            config('services.midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        );

        if (
            ! is_string($serverKey) || trim($serverKey) === ''
            || ! is_string($clientKey) || trim($clientKey) === ''
        ) {
            throw new RuntimeException('Midtrans credentials are missing.');
        }

        if (! is_bool($isProduction)) {
            throw new RuntimeException('Midtrans environment configuration is invalid.');
        }

        if ($order->midtrans_order_id === null || $order->payment_expires_at === null) {
            throw new RuntimeException('Order is missing Midtrans payment metadata.');
        }

        Config::$serverKey = trim($serverKey);
        Config::$clientKey = trim($clientKey);
        Config::$isProduction = $isProduction;
        Config::$isSanitized = true;
        Config::$is3ds = true;

        Config::$curlOptions = [
            // The SDK drops its Basic Auth header when merging an empty custom-header list.
            CURLOPT_HTTPHEADER => ['Expect:'],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ];

        Config::$paymentIdempotencyKey = 'checkout-'.$order->id;

        try {
            $response = Snap::createTransaction([
                'transaction_details' => [
                    'order_id' => $order->midtrans_order_id,
                    'gross_amount' => $order->total_amount,
                ],
                'customer_details' => [
                    'first_name' => $order->customer_name,
                    'phone' => $order->customer_whatsapp,
                ],
                'enabled_payments' => [$order->payment_method],
                'expiry' => [
                    'start_time' => $order->created_at
                        ->timezone('Asia/Jakarta')
                        ->format('Y-m-d H:i:s O'),
                    'unit' => 'minute',
                    'duration' => 15,
                ],
            ]);
        } finally {
            Config::$paymentIdempotencyKey = null;
            Config::$curlOptions = [];
        }

        if (! is_string($response->token ?? null) || $response->token === '') {
            throw new RuntimeException('Midtrans did not return a Snap token.');
        }

        return $response->token;
    }

    public function hasValidNotificationSignature(array $notification): bool
    {
        $serverKey = config('services.midtrans.server_key');
        $orderId = $notification['order_id'] ?? null;
        $statusCode = $notification['status_code'] ?? null;
        $grossAmount = $notification['gross_amount'] ?? null;
        $signature = $notification['signature_key'] ?? null;

        if (
            ! is_string($serverKey) || trim($serverKey) === ''
            || ! is_string($orderId)
            || ! is_string($statusCode)
            || ! is_string($grossAmount)
            || ! is_string($signature)
        ) {
            return false;
        }

        $serverKey = trim($serverKey);
        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expectedSignature, $signature);
    }
}
