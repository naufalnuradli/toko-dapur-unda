<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditService
{
    public function createInvoice(Order $order): string
    {
        $secretKey = config('services.xendit.secret_key');

        if (! is_string($secretKey) || trim($secretKey) === '') {
            throw new RuntimeException('Xendit Secret Key is missing.');
        }

        if ($order->id === null || $order->created_at === null) {
            throw new RuntimeException('Order is missing invoice metadata.');
        }

        $order->loadMissing('user');

        if (! is_string($order->user?->email) || $order->user->email === '') {
            throw new RuntimeException('Customer email is missing for the Xendit invoice.');
        }

        $response = Http::acceptJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->withBasicAuth(trim($secretKey), '')
            ->post('https://api.xendit.co/v2/invoices', [
                'external_id' => 'order-'.$order->id.'-'.$order->created_at->timestamp,
                'amount' => (int) $order->total_amount,
                'payer_email' => $order->user->email,
                'description' => 'Pembayaran Pesanan #'.$order->id,
                'customer' => [
                    'given_names' => $order->customer_name,
                    'mobile_number' => $order->customer_whatsapp,
                ],
                'success_redirect_url' => route('checkout.show', [
                    'order' => $order->id,
                    'payment' => 'success',
                ]),
                'failure_redirect_url' => route('checkout.show', [
                    'order' => $order->id,
                    'payment' => 'failure',
                ]),
                'invoice_duration' => 900,
                'currency' => 'IDR',
            ]);

        $response->throw();

        $invoiceUrl = $response->json('invoice_url');
        $invoiceHost = is_string($invoiceUrl)
            ? strtolower((string) parse_url($invoiceUrl, PHP_URL_HOST))
            : null;

        if (
            ! is_string($invoiceUrl)
            || filter_var($invoiceUrl, FILTER_VALIDATE_URL) === false
            || parse_url($invoiceUrl, PHP_URL_SCHEME) !== 'https'
            || ! is_string($invoiceHost)
            || ! ($invoiceHost === 'checkout.xendit.co' || str_ends_with($invoiceHost, '.xendit.co'))
        ) {
            throw new RuntimeException('Xendit did not return a valid invoice URL.');
        }

        return $invoiceUrl;
    }
}
