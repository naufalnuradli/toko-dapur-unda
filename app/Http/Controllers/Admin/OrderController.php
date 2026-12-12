<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAdminOrderRequest;
use App\Models\Notification;
use App\Models\Order;
use App\Services\OrderStockService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = Validator::make($request->query(), [
            'status' => ['nullable', 'string', 'in:awaiting_payment,awaiting_processing,packaged,ready_for_pickup,completed,cancelled'],
            'payment_method' => ['nullable', 'string', 'in:qris,bri_va,cash'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ])->validate();

        $status = $filters['status'] ?? null;
        $paymentMethod = $filters['payment_method'] ?? null;
        $date = $filters['date'] ?? null;
        $search = trim($filters['search'] ?? '');

        $ordersQuery = Order::query()->with('items.product');

        if ($status !== null) {
            $ordersQuery->where('order_status', $status);
        }

        if ($paymentMethod !== null) {
            $ordersQuery->where('payment_method', $paymentMethod);
        }

        if ($date !== null) {
            $localDate = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta');
            $start = $localDate->setTimezone(config('app.timezone'));
            $end = $localDate->addDay()->setTimezone(config('app.timezone'));

            $ordersQuery
                ->where('created_at', '>=', $start)
                ->where('created_at', '<', $end);
        }

        if ($search !== '') {
            $cleanSearch = ltrim($search, '#');
            $normalizedCode = strtoupper($cleanSearch);
            $driver = $ordersQuery->getConnection()->getDriverName();
            $isUtc = config('app.timezone') === 'UTC';

            $ordersQuery->where(function ($query) use ($search, $cleanSearch, $normalizedCode, $driver, $isUtc): void {
                $query->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_whatsapp', 'like', "%{$search}%")
                    ->orWhere('midtrans_order_id', 'like', "%{$cleanSearch}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if (preg_match('/^\d+$/', $cleanSearch) === 1) {
                    $query->orWhere('id', (int) $cleanSearch);
                } elseif (preg_match('/^(?:ORD-)?(?:\d{4,6}-)?(\d+)$/', $normalizedCode, $matches) === 1) {
                    $query->orWhere('id', (int) $matches[1]);
                }

                if ($driver === 'sqlite') {
                    $createdExpr = $isUtc ? "datetime(created_at, '+7 hours')" : 'created_at';
                    $query->orWhereRaw(
                        "('ORD-' || strftime('%Y%m', {$createdExpr}) || '-' || printf('%04d', id)) LIKE ?",
                        ["%{$normalizedCode}%"]
                    );
                } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                    $createdExpr = $isUtc ? 'DATE_ADD(created_at, INTERVAL 7 HOUR)' : 'created_at';
                    $query->orWhereRaw(
                        "CONCAT('ORD-', DATE_FORMAT({$createdExpr}, '%Y%m'), '-', LPAD(id, 4, '0')) LIKE ?",
                        ["%{$normalizedCode}%"]
                    );
                }
            });
        }

        $orders = $ordersQuery->latest()->paginate(10)->withQueryString();

        $statusCounts = Order::query()
            ->select('order_status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        $statusTabs = collect([
            [null, 'Semua Pesanan'],
            [Order::STATUS_AWAITING_PAYMENT, 'Menunggu Pembayaran'],
            [Order::STATUS_AWAITING_PROCESSING, 'Pesanan Masuk'],
            [Order::STATUS_PACKAGED, 'Dikemas'],
            [Order::STATUS_READY_FOR_PICKUP, 'Siap Diambil'],
            [Order::STATUS_COMPLETED, 'Selesai'],
            [Order::STATUS_CANCELLED, 'Dibatalkan'],
        ])->map(fn (array $tab): array => [
            'status' => $tab[0],
            'label' => $tab[1],
            'count' => $tab[0] === null ? Order::query()->count() : (int) $statusCounts->get($tab[0], 0),
        ])->values();

        $viewData = [
            'orders' => $orders,
            'statusTabs' => $statusTabs,
            'selectedStatus' => $status,
            'selectedPaymentMethod' => $paymentMethod,
            'selectedDate' => $date,
            'search' => $search,
            'orderStatusLabels' => $this->orderStatusLabels(),
            'paymentMethodLabels' => $this->paymentMethodLabels(),
            'paymentStatusLabels' => $this->paymentStatusLabels(),
        ];

        if ($request->ajax() || $request->boolean('partial')) {
            return response()->json([
                'html' => view('admin.orders.partials.queue-list', $viewData)->render(),
                'selectedStatus' => $status ?? '',
                'counts' => $statusTabs->mapWithKeys(fn (array $tab): array => [
                    (string) ($tab['status'] ?? '') => $tab['count'],
                ])->all(),
            ]);
        }

        return view('admin.orders.index', $viewData);
    }

    public function show(Order $order): View
    {
        $order->load('items.product');

        return view('admin.orders.show', [
            'order' => $order,
            'availableTransitions' => $this->availableTransitions($order),
        ]);
    }

    public function update(
        UpdateAdminOrderRequest $request,
        Order $order,
        OrderStockService $stock,
    ): RedirectResponse {
        $targetStatus = $request->validated('order_status');

        DB::transaction(function () use ($order, $targetStatus, $stock): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($targetStatus, $this->availableTransitions($lockedOrder), true)) {
                throw ValidationException::withMessages([
                    'order_status' => 'Perubahan status pesanan ini tidak diperbolehkan.',
                ]);
            }

            if (
                $targetStatus === Order::STATUS_COMPLETED
                && $lockedOrder->payment_status !== Order::PAYMENT_STATUS_PAID
            ) {
                throw ValidationException::withMessages([
                    'order_status' => 'Pesanan hanya dapat diselesaikan setelah pembayaran dikonfirmasi.',
                ]);
            }

            if ($targetStatus === Order::STATUS_CANCELLED) {
                $stock->restoreReservedStock($lockedOrder);
            }

            $lockedOrder->order_status = $targetStatus;
            $lockedOrder->save();

            $this->notifyCustomerStatusChange($lockedOrder, $targetStatus);
        }, attempts: 3);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Status pesanan berhasil diperbarui.');
    }

    public function confirmCashPayment(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (
                $lockedOrder->payment_method !== 'cash'
                || $lockedOrder->payment_status !== Order::PAYMENT_STATUS_UNPAID
                || $lockedOrder->order_status !== Order::STATUS_READY_FOR_PICKUP
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran tunai hanya dapat dikonfirmasi untuk pesanan siap diambil yang belum dibayar.',
                ]);
            }

            $lockedOrder->payment_status = Order::PAYMENT_STATUS_PAID;
            $lockedOrder->save();

            if ($lockedOrder->user_id !== null) {
                Notification::query()->create([
                    'user_id' => $lockedOrder->user_id,
                    'order_id' => $lockedOrder->id,
                    'title' => "Pembayaran Tunai Pesanan #{$lockedOrder->id} Lunas",
                    'message' => 'Pembayaran tunai di toko sebesar Rp '.number_format($lockedOrder->total_amount, 0, ',', '.').' telah dikonfirmasi oleh kasir.',
                    'type' => Notification::TYPE_PAYMENT_CONFIRMED,
                    'action_url' => '/pesanan',
                ]);
            }
        }, attempts: 3);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Pembayaran tunai berhasil dikonfirmasi.');
    }

    /**
     * @return array<string, string>
     */
    private function orderStatusLabels(): array
    {
        return [
            Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            Order::STATUS_AWAITING_PROCESSING => 'Menunggu Diproses',
            Order::STATUS_PACKAGED => 'Dikemas',
            Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
            Order::STATUS_COMPLETED => 'Selesai',
            Order::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function paymentMethodLabels(): array
    {
        return [
            'qris' => 'QRIS',
            'bri_va' => 'Transfer BRI',
            'cash' => 'Tunai di Toko',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function paymentStatusLabels(): array
    {
        return [
            Order::PAYMENT_STATUS_UNPAID => 'Belum Dibayar',
            Order::PAYMENT_STATUS_PENDING => 'Menunggu Pembayaran',
            Order::PAYMENT_STATUS_PAID => 'Lunas',
            Order::PAYMENT_STATUS_FAILED => 'Gagal',
            Order::PAYMENT_STATUS_EXPIRED => 'Kedaluwarsa',
            Order::PAYMENT_STATUS_REFUNDED => 'Dikembalikan',
        ];
    }

    /**
     * @return list<string>
     */
    private function availableTransitions(Order $order): array
    {
        if ($order->order_status === Order::STATUS_AWAITING_PROCESSING) {
            return [Order::STATUS_PACKAGED, Order::STATUS_CANCELLED];
        }

        if ($order->order_status === Order::STATUS_AWAITING_PAYMENT) {
            return [Order::STATUS_CANCELLED];
        }

        if ($order->order_status === Order::STATUS_PACKAGED) {
            return [Order::STATUS_READY_FOR_PICKUP, Order::STATUS_CANCELLED];
        }

        if ($order->order_status === Order::STATUS_READY_FOR_PICKUP) {
            return [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED];
        }

        return [];
    }

    private function notifyCustomerStatusChange(Order $order, string $targetStatus): void
    {
        if ($order->user_id === null) {
            return;
        }

        $payload = match ($targetStatus) {
            Order::STATUS_PACKAGED => [
                'title' => "Pesanan #{$order->id} Sedang Dikemas",
                'message' => 'Pesanan sedang dikemas oleh tim dapur.',
                'type' => Notification::TYPE_ORDER_PACKED,
            ],
            Order::STATUS_READY_FOR_PICKUP => [
                'title' => "Pesanan #{$order->id} Siap Diambil",
                'message' => 'Pesanan siap diambil di Outlet Dapur Unda Pusat.',
                'type' => Notification::TYPE_ORDER_READY,
            ],
            Order::STATUS_COMPLETED => [
                'title' => "Pesanan #{$order->id} Selesai",
                'message' => 'Pesanan selesai. Terima kasih telah berbelanja!',
                'type' => Notification::TYPE_ORDER_COMPLETED,
            ],
            default => null,
        };

        if ($payload === null) {
            return;
        }

        Notification::query()->create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'title' => $payload['title'],
            'message' => $payload['message'],
            'type' => $payload['type'],
            'action_url' => $targetStatus === Order::STATUS_COMPLETED
                ? route('orders.show', $order, false)
                : '/pesanan',
        ]);
    }
}
