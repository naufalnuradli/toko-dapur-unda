<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = CarbonImmutable::now('Asia/Jakarta');
        $startOfDay = $today->startOfDay()->utc();
        $startOfNextDay = $today->addDay()->startOfDay()->utc();
        $todayDate = $today->toDateString();

        $dailySummary = Order::query()
            ->where('created_at', '>=', $startOfDay)
            ->where('created_at', '<', $startOfNextDay)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END), 0) as sales_amount',
                [Order::PAYMENT_STATUS_PAID],
            )
            ->selectRaw(
                'COUNT(CASE WHEN payment_status = ? THEN 1 END) as paid_order_count',
                [Order::PAYMENT_STATUS_PAID],
            )
            ->selectRaw(
                'COUNT(CASE WHEN payment_status = ? AND payment_method IN (?, ?) THEN 1 END) as online_payment_count',
                [Order::PAYMENT_STATUS_PAID, 'qris', 'bri_va'],
            )
            ->selectRaw(
                'COUNT(CASE WHEN payment_status = ? AND payment_method = ? THEN 1 END) as cash_payment_count',
                [Order::PAYMENT_STATUS_PAID, 'cash'],
            )
            ->selectRaw(
                'COUNT(CASE WHEN order_status = ? THEN 1 END) as new_order_count',
                [Order::STATUS_AWAITING_PROCESSING],
            )
            ->selectRaw(
                'COUNT(CASE WHEN order_status = ? THEN 1 END) as packaged_order_count',
                [Order::STATUS_PACKAGED],
            )
            ->selectRaw(
                'COUNT(CASE WHEN order_status = ? THEN 1 END) as ready_order_count',
                [Order::STATUS_READY_FOR_PICKUP],
            )
            ->selectRaw(
                'COUNT(CASE WHEN order_status = ? THEN 1 END) as completed_order_count',
                [Order::STATUS_COMPLETED],
            )
            ->selectRaw(
                'COUNT(CASE WHEN order_status IN (?, ?, ?, ?) THEN 1 END) as pipeline_order_count',
                [
                    Order::STATUS_AWAITING_PROCESSING,
                    Order::STATUS_PACKAGED,
                    Order::STATUS_READY_FOR_PICKUP,
                    Order::STATUS_COMPLETED,
                ],
            )
            ->first();

        $readyForPickupToday = Order::query()
            ->where('order_status', Order::STATUS_READY_FOR_PICKUP)
            ->whereDate('pickup_date', $todayDate)
            ->count();

        $attentionOrders = Order::query()
            ->where('order_status', Order::STATUS_AWAITING_PROCESSING)
            ->with([
                'items' => fn ($query) => $query->select('id', 'order_id', 'product_name', 'quantity'),
            ])
            ->orderByRaw(
                'CASE WHEN payment_status = ? AND payment_method IN (?, ?) THEN 0 ELSE 1 END',
                [Order::PAYMENT_STATUS_PAID, 'qris', 'bri_va'],
            )
            ->latest()
            ->limit(4)
            ->get();

        $lowStockCount = Product::query()
            ->where('stock', '>', 0)
            ->where('stock', '<', 5)
            ->count();

        $lowStockProducts = Product::query()
            ->where('stock', '>', 0)
            ->where('stock', '<', 5)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'category', 'stock']);

        $paidOrderCount = (int) $dailySummary->paid_order_count;
        $salesAmount = (int) $dailySummary->sales_amount;

        return view('admin.dashboard.index', [
            'todayLabel' => $today->locale('id')->translatedFormat('l, d F Y'),
            'salesAmount' => $salesAmount,
            'paidOrderCount' => $paidOrderCount,
            'averagePaidOrder' => $paidOrderCount > 0 ? intdiv($salesAmount, $paidOrderCount) : 0,
            'onlinePaymentCount' => (int) $dailySummary->online_payment_count,
            'cashPaymentCount' => (int) $dailySummary->cash_payment_count,
            'readyForPickupToday' => $readyForPickupToday,
            'pipeline' => [
                [
                    'label' => 'Pesanan Masuk',
                    'description' => 'Pesanan hari ini menunggu diproses.',
                    'count' => (int) $dailySummary->new_order_count,
                    'class' => 'is-new',
                    'status' => Order::STATUS_AWAITING_PROCESSING,
                    'cta' => 'Kelola Pesanan Masuk →',
                ],
                [
                    'label' => 'Dikemas',
                    'description' => 'Pesanan hari ini sedang disiapkan.',
                    'count' => (int) $dailySummary->packaged_order_count,
                    'class' => 'is-packaged',
                    'status' => Order::STATUS_PACKAGED,
                    'cta' => 'Kelola Pesanan Dikemas →',
                ],
                [
                    'label' => 'Siap Diambil',
                    'description' => 'Pesanan hari ini siap di outlet.',
                    'count' => (int) $dailySummary->ready_order_count,
                    'class' => 'is-ready',
                    'status' => Order::STATUS_READY_FOR_PICKUP,
                    'cta' => 'Lihat Pesanan Siap Diambil →',
                ],
                [
                    'label' => 'Selesai',
                    'description' => 'Pesanan hari ini telah diambil.',
                    'count' => (int) $dailySummary->completed_order_count,
                    'class' => 'is-completed',
                    'status' => Order::STATUS_COMPLETED,
                    'date' => $todayDate,
                    'cta' => 'Lihat Pesanan Selesai Hari Ini →',
                ],
            ],
            'pipelineOrderCount' => (int) $dailySummary->pipeline_order_count,
            'attentionOrders' => $attentionOrders,
            'lowStockCount' => $lowStockCount,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
