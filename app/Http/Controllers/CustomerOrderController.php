<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\OrderStockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab')->value();
        $initialTab = $tab === 'history' ? 'history' : 'active';
        $newOrderParam = $request->query('new_order');
        $highlightOrderId = is_string($newOrderParam) && ctype_digit($newOrderParam)
            ? (int) $newOrderParam
            : null;

        $userId = $request->user()->id;

        $activeOrders = Order::query()
            ->with(['items.product', 'review'])
            ->where('user_id', $userId)
            ->whereIn('order_status', [
                Order::STATUS_AWAITING_PAYMENT,
                Order::STATUS_AWAITING_PROCESSING,
                Order::STATUS_PACKAGED,
                Order::STATUS_READY_FOR_PICKUP,
            ])
            ->where(function ($query): void {
                $query
                    ->where('order_status', '!=', Order::STATUS_AWAITING_PAYMENT)
                    ->orWhere(function ($query): void {
                        $query
                            ->where('payment_status', Order::PAYMENT_STATUS_PENDING)
                            ->where(function ($query): void {
                                $query
                                    ->whereNull('payment_expires_at')
                                    ->orWhere('payment_expires_at', '>', now());
                            });
                    });
            })
            ->latest()
            ->get();

        $completedOrders = Order::query()
            ->with(['items.product', 'review'])
            ->where('user_id', $userId)
            ->where('order_status', Order::STATUS_COMPLETED)
            ->latest()
            ->get();

        return view('customer.orders.index', [
            'activeOrders' => $activeOrders,
            'completedOrders' => $completedOrders,
            'activeTab' => $initialTab,
            'products' => Product::all(),
            'highlightOrderId' => $highlightOrderId,
        ]);
    }

    public function show(Order $order): View|RedirectResponse
    {
        abort_if($order->user_id !== Auth::id(), 404);

        if ($order->order_status !== Order::STATUS_COMPLETED) {
            return redirect()->route('orders.index');
        }

        $order->loadMissing(['items.product', 'review']);

        return view('customer.orders.show', [
            'order' => $order,
            'products' => Product::all(),
        ]);
    }

    public function showQris(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->payment_method !== 'qris') {
            return redirect()->route('orders.index');
        }

        if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
            return redirect()
                ->route('orders.index', ['new_order' => $order->id])
                ->with('status', "Pembayaran pesanan #{$order->id} telah lunas.");
        }

        $order->loadMissing('items');

        return view('customer.qris', [
            'order' => $order,
            'products' => Product::all(),
        ]);
    }

    public function downloadQr(Order $order): Response
    {
        abort_if($order->user_id !== Auth::id(), 404);

        $qrUrl = $order->qris_url;
        abort_unless(is_string($qrUrl) && trim($qrUrl) !== '', 404);

        try {
            $response = Http::timeout(15)->get($qrUrl);
        } catch (Throwable $exception) {
            report($exception);
            abort(502, 'Gagal mengambil gambar kode QRIS.');
        }

        if (! $response->successful() || $response->body() === '') {
            abort(502, 'Gagal mengambil gambar kode QRIS.');
        }

        $orderIdentifier = $order->order_number ?? $order->id;
        $filename = "QRIS-Dapur-Unda-{$orderIdentifier}.png";

        return response($response->body(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function showVa(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->payment_method !== 'bri_va') {
            return redirect()->route('orders.index');
        }

        if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
            return redirect()
                ->route('orders.index', ['new_order' => $order->id])
                ->with('status', "Pembayaran pesanan #{$order->id} telah lunas.");
        }

        $order->loadMissing('items');

        return view('customer.va', [
            'order' => $order,
            'products' => Product::all(),
        ]);
    }

    public function paymentStatus(
        Request $request,
        Order $order,
        MidtransService $midtrans,
        OrderStockService $stock,
    ): JsonResponse {
        abort_unless($order->user_id === $request->user()->id, 403);

        $redirectUrl = route('orders.index', ['new_order' => $order->id]);

        if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
            return response()->json([
                'is_paid' => true,
                'is_expired' => false,
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'transaction_status' => 'settlement',
                'redirect_url' => $redirectUrl,
            ]);
        }

        $transactionStatus = null;
        $checkFailed = false;

        if ($order->payment_status === Order::PAYMENT_STATUS_PENDING && filled($order->midtrans_order_id)) {
            try {
                $statusResponse = $midtrans->getTransactionStatus((string) $order->midtrans_order_id);
                $statusCode = (string) ($statusResponse['status_code'] ?? '');
                $responseOrderId = $statusResponse['order_id'] ?? null;
                $grossAmount = $statusResponse['gross_amount'] ?? null;
                $transactionStatus = strtolower((string) ($statusResponse['transaction_status'] ?? ''));
                $fraudStatus = strtolower((string) ($statusResponse['fraud_status'] ?? ''));
                $transactionId = is_string($statusResponse['transaction_id'] ?? null)
                    ? $statusResponse['transaction_id']
                    : null;

                $hasValidStatusResponse = $statusCode === '200'
                    && $responseOrderId === $order->midtrans_order_id
                    && ($grossAmount === null || (string) $grossAmount === number_format($order->total_amount, 2, '.', ''));

                if (
                    $hasValidStatusResponse
                    && (
                        $transactionStatus === 'settlement'
                        || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'))
                    )
                ) {
                    $order = DB::transaction(function () use ($order, $transactionId): Order {
                        $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                        if ($lockedOrder->payment_status !== Order::PAYMENT_STATUS_PAID) {
                            $lockedOrder->payment_status = Order::PAYMENT_STATUS_PAID;
                            if ($lockedOrder->order_status === Order::STATUS_AWAITING_PAYMENT) {
                                $lockedOrder->order_status = Order::STATUS_AWAITING_PROCESSING;
                            }
                            if ($transactionId !== null && $lockedOrder->midtrans_transaction_id === null) {
                                $lockedOrder->midtrans_transaction_id = $transactionId;
                            }
                            $lockedOrder->save();

                            $this->notifyPaymentConfirmed($lockedOrder);
                        }

                        return $lockedOrder;
                    }, attempts: 3);
                } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                    $order = DB::transaction(function () use ($order, $transactionStatus, $transactionId, $stock): Order {
                        $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                        if (! in_array($lockedOrder->payment_status, [
                            Order::PAYMENT_STATUS_PAID,
                            Order::PAYMENT_STATUS_REFUNDED,
                            Order::PAYMENT_STATUS_FAILED,
                            Order::PAYMENT_STATUS_EXPIRED,
                        ], true)) {
                            $lockedOrder->payment_status = $transactionStatus === 'expire'
                                ? Order::PAYMENT_STATUS_EXPIRED
                                : Order::PAYMENT_STATUS_FAILED;

                            if ($transactionId !== null && $lockedOrder->midtrans_transaction_id === null) {
                                $lockedOrder->midtrans_transaction_id = $transactionId;
                            }

                            if ($lockedOrder->order_status !== Order::STATUS_CANCELLED) {
                                $stock->restoreReservedStock($lockedOrder);
                                $lockedOrder->order_status = Order::STATUS_CANCELLED;
                            }

                            $lockedOrder->save();
                        }

                        return $lockedOrder;
                    }, attempts: 3);
                }
            } catch (Throwable $exception) {
                report($exception);
                $checkFailed = true;
            }
        }

        $isPaid = $order->payment_status === Order::PAYMENT_STATUS_PAID;
        $isExpired = in_array($order->payment_status, [
            Order::PAYMENT_STATUS_EXPIRED,
            Order::PAYMENT_STATUS_FAILED,
        ], true) || $order->order_status === Order::STATUS_CANCELLED;

        return response()->json([
            'is_paid' => $isPaid,
            'is_expired' => $isExpired,
            'payment_status' => $order->payment_status,
            'order_status' => $order->order_status,
            'transaction_status' => $transactionStatus,
            'check_failed' => $checkFailed,
            'redirect_url' => $redirectUrl,
        ]);
    }

    public function realtimeStatus(Order $order): JsonResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $statusMeta = match ($order->order_status) {
            Order::STATUS_AWAITING_PAYMENT => [
                'label' => 'Menunggu Pembayaran',
                'pill_class' => 'status-pill--pending',
                'stage_summary' => 'Tahap 1 dari 4: Menunggu Pembayaran',
                'step' => 1,
            ],
            Order::STATUS_AWAITING_PROCESSING => [
                'label' => 'Pesanan Masuk',
                'pill_class' => 'status-pill--incoming',
                'stage_summary' => 'Tahap 1 dari 4: Pesanan Masuk',
                'step' => 1,
            ],
            Order::STATUS_PACKAGED => [
                'label' => 'Sedang Dikemas',
                'pill_class' => 'status-pill--packaged',
                'stage_summary' => 'Tahap 2 dari 4: Sedang Dikemas',
                'step' => 2,
            ],
            Order::STATUS_READY_FOR_PICKUP => [
                'label' => 'Siap Diambil di Outlet',
                'pill_class' => 'status-pill--ready',
                'stage_summary' => 'Tahap 3 dari 4: Paket Siap Ambil',
                'step' => 3,
            ],
            Order::STATUS_COMPLETED => [
                'label' => 'Selesai',
                'pill_class' => 'status-pill--completed',
                'stage_summary' => 'Tahap 4 dari 4: Pesanan Selesai',
                'step' => 4,
            ],
            Order::STATUS_CANCELLED => [
                'label' => 'Dibatalkan',
                'pill_class' => 'status-pill--cancelled',
                'stage_summary' => 'Pesanan Dibatalkan',
                'step' => 0,
            ],
            default => [
                'label' => 'Pesanan Masuk',
                'pill_class' => 'status-pill--incoming',
                'stage_summary' => 'Tahap 1 dari 4: Pesanan Masuk',
                'step' => 1,
            ],
        };

        $methodRaw = strtolower((string) $order->payment_method);
        $isCash = in_array($methodRaw, ['cash', 'tunai', 'cod', 'tunai_di_toko'], true);
        $paymentStatusLabel = match (true) {
            $order->payment_status === Order::PAYMENT_STATUS_PAID => 'Lunas',
            $isCash => 'Belum Lunas (Tunai di Toko)',
            $order->payment_status === Order::PAYMENT_STATUS_EXPIRED => 'Kadaluarsa',
            $order->payment_status === Order::PAYMENT_STATUS_FAILED => 'Gagal',
            $order->payment_status === Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
            default => 'Belum Lunas',
        };

        $isFinal = in_array($order->order_status, [
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ], true) || in_array($order->payment_status, [
            Order::PAYMENT_STATUS_EXPIRED,
            Order::PAYMENT_STATUS_FAILED,
        ], true);

        return response()->json([
            'status' => $order->order_status,
            'status_label' => $statusMeta['label'],
            'status_pill_class' => $statusMeta['pill_class'],
            'stage_summary' => $statusMeta['stage_summary'],
            'current_step' => $statusMeta['step'],
            'payment_status' => $order->payment_status,
            'payment_status_label' => $paymentStatusLabel,
            'is_final' => $isFinal,
            'updated_at' => $order->updated_at?->toIso8601String(),
            'updated_time_wib' => $order->updated_at?->timezone('Asia/Jakarta')->translatedFormat('H:i').' WIB',
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function downloadReceipt(Order $order): Response
    {
        abort_if($order->user_id !== Auth::id(), 403);

        $order->loadMissing(['items.product', 'user']);

        $pdf = Pdf::loadView('customer.orders.receipt-pdf', [
            'order' => $order,
        ])->setPaper('a5', 'portrait');

        return $pdf->download("struk-{$order->id}.pdf");
    }

    public function storeReview(StoreReviewRequest $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless(
            $order->order_status === Order::STATUS_COMPLETED
                && $order->payment_status === Order::PAYMENT_STATUS_PAID,
            403,
        );

        Review::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'user_id' => $request->user()->id,
                'rating' => $request->integer('rating'),
                'body' => $request->string('body')->squish()->value(),
            ],
        );

        return redirect()
            ->to(route('home').'#testimoni')
            ->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim dan kini tampil di beranda.');
    }

    private function notifyPaymentConfirmed(Order $order): void
    {
        $formattedTotal = number_format($order->total_amount, 0, ',', '.');
        $paymentLabel = $order->payment_method === 'bri_va' ? 'BRI Virtual Account' : 'QRIS';

        if ($order->user_id !== null) {
            $customerNotified = Notification::query()
                ->where('order_id', $order->id)
                ->where('user_id', $order->user_id)
                ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
                ->exists();

            if (! $customerNotified) {
                Notification::query()->create([
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'title' => "Pembayaran Pesanan #{$order->id} Lunas",
                    'message' => "Pembayaran {$paymentLabel} sebesar Rp {$formattedTotal} telah dikonfirmasi. Pesanan Anda segera diproses.",
                    'type' => Notification::TYPE_PAYMENT_CONFIRMED,
                    'action_url' => '/pesanan',
                ]);
            }
        }

        $adminIds = User::query()
            ->where('role', 'admin')
            ->pluck('id');

        $adminOrderUrl = route('admin.orders.show', $order, false);

        foreach ($adminIds as $adminId) {
            $adminNotified = Notification::query()
                ->where('order_id', $order->id)
                ->where('user_id', $adminId)
                ->where('type', Notification::TYPE_PAYMENT_CONFIRMED)
                ->exists();

            if (! $adminNotified) {
                Notification::query()->create([
                    'user_id' => $adminId,
                    'order_id' => $order->id,
                    'title' => "Pembayaran {$paymentLabel} Pesanan #{$order->id} Lunas",
                    'message' => "Pembayaran {$paymentLabel} pesanan #{$order->id} dari {$order->customer_name} sebesar Rp {$formattedTotal} telah lunas dan siap diproses.",
                    'type' => Notification::TYPE_PAYMENT_CONFIRMED,
                    'action_url' => $adminOrderUrl,
                ]);
            }
        }
    }
}
