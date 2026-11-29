<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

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
            ->with(['items', 'review'])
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
            ->with(['items', 'review'])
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

    public function downloadReceipt(Order $order): Response
    {
        abort_if($order->user_id !== auth::id(), 403);

        $order->loadMissing(['items', 'user']);

        $pdf = Pdf::loadView('customer.orders.receipt-pdf', [
            'order' => $order,
        ])->setPaper('a4', 'portrait');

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
            ->route('orders.index', ['tab' => 'history'])
            ->with('status', 'Ulasan Anda berhasil disimpan.');
    }
}
