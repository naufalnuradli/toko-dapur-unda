<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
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

    /**
     * @return array{
     *     transaction_id: string|null,
     *     order_id: string,
     *     qr_url: string,
     *     qr_string: string|null,
     *     expiry_time: string|null,
     * }
     */
    public function createQrisCharge(Order $order): array
    {
        $serverKey = $this->resolveServerKey();
        $midtransOrderId = $order->midtrans_order_id ?: 'DUNDA-'.$order->id;

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => (int) $order->total_amount,
            ],
            'qris' => [
                'acquirer' => 'airpay shopee',
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'phone' => $order->customer_whatsapp,
            ],
            'custom_expiry' => [
                'expiry_duration' => 15,
                'unit' => 'minute',
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->coreApiBaseUrl().'/charge', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans QRIS charge request failed with HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Midtrans QRIS charge returned an invalid response.');
        }

        $statusCode = (string) ($data['status_code'] ?? '');
        if (! in_array($statusCode, ['200', '201'], true)) {
            $message = is_string($data['status_message'] ?? null) ? $data['status_message'] : 'Unknown Midtrans error';
            throw new RuntimeException('Midtrans QRIS charge failed: '.$message);
        }

        $qrUrl = null;
        foreach ($data['actions'] ?? [] as $action) {
            if (is_array($action) && ($action['name'] ?? null) === 'generate-qr-code' && is_string($action['url'] ?? null)) {
                $qrUrl = $action['url'];
                break;
            }
        }

        if (! is_string($qrUrl) || trim($qrUrl) === '') {
            throw new RuntimeException('Midtrans did not return a QRIS image URL.');
        }

        return [
            'transaction_id' => is_string($data['transaction_id'] ?? null) ? $data['transaction_id'] : null,
            'order_id' => is_string($data['order_id'] ?? null) ? $data['order_id'] : $midtransOrderId,
            'qr_url' => $qrUrl,
            'qr_string' => is_string($data['qr_string'] ?? null) ? $data['qr_string'] : null,
            'expiry_time' => is_string($data['expiry_time'] ?? null) ? $data['expiry_time'] : null,
        ];
    }

    /**
     * @return array{
     *     transaction_id: string|null,
     *     order_id: string,
     *     va_number: string,
     *     bank: string,
     *     expiry_time: string|null,
     * }
     */
    public function createBriVaCharge(Order $order): array
    {
        $serverKey = $this->resolveServerKey();
        $midtransOrderId = $order->midtrans_order_id ?: 'DUNDA-'.$order->id;

        $customerEmail = $order->relationLoaded('user')
            ? $order->user?->email
            : ($order->user_id !== null ? $order->user()->value('email') : null);

        $customerDetails = array_filter([
            'first_name' => $order->customer_name,
            'email' => $customerEmail,
            'phone' => $order->customer_whatsapp,
        ], static fn ($value): bool => is_string($value) && trim($value) !== '');

        $payload = [
            'payment_type' => 'bank_transfer',
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => (int) $order->total_amount,
            ],
            'bank_transfer' => [
                'bank' => 'bri',
            ],
            'customer_details' => $customerDetails,
            'custom_expiry' => [
                'expiry_duration' => 15,
                'unit' => 'minute',
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->coreApiBaseUrl().'/charge', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans BRI VA charge request failed with HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Midtrans BRI VA charge returned an invalid response.');
        }

        $statusCode = (string) ($data['status_code'] ?? '');
        if (! in_array($statusCode, ['200', '201'], true)) {
            $message = is_string($data['status_message'] ?? null) ? $data['status_message'] : 'Unknown Midtrans error';
            throw new RuntimeException('Midtrans BRI VA charge failed: '.$message);
        }

        $vaNumber = null;
        $bank = 'bri';

        $firstVa = $data['va_numbers'][0] ?? null;
        if (is_array($firstVa)) {
            if (is_string($firstVa['va_number'] ?? null) && trim($firstVa['va_number']) !== '') {
                $vaNumber = trim($firstVa['va_number']);
            }
            if (is_string($firstVa['bank'] ?? null) && trim($firstVa['bank']) !== '') {
                $bank = strtolower(trim($firstVa['bank']));
            }
        }

        if ($vaNumber === null && is_string($data['permata_va_number'] ?? null) && trim($data['permata_va_number']) !== '') {
            $vaNumber = trim($data['permata_va_number']);
        }

        if ($vaNumber === null) {
            throw new RuntimeException('Midtrans did not return a BRI Virtual Account number.');
        }

        return [
            'transaction_id' => is_string($data['transaction_id'] ?? null) ? $data['transaction_id'] : null,
            'order_id' => is_string($data['order_id'] ?? null) ? $data['order_id'] : $midtransOrderId,
            'va_number' => $vaNumber,
            'bank' => $bank,
            'expiry_time' => is_string($data['expiry_time'] ?? null) ? $data['expiry_time'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $midtransOrderId): array
    {
        $serverKey = $this->resolveServerKey();

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->coreApiBaseUrl().'/'.rawurlencode($midtransOrderId).'/status');

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans status check failed with HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Midtrans status check returned an invalid response.');
        }

        return $data;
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

    private function resolveServerKey(): string
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || trim($serverKey) === '') {
            throw new RuntimeException('Midtrans credentials are missing.');
        }

        return trim($serverKey);
    }

    private function coreApiBaseUrl(): string
    {
        $isProduction = filter_var(
            config('services.midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        );

        if (! is_bool($isProduction)) {
            throw new RuntimeException('Midtrans environment configuration is invalid.');
        }

        return $isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }
}
