<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->latest('id')->paginate(10),
        ]);
    }

    public function show(Order $order, PaymentManager $gateways): View
    {
        $this->authorize('view', $order);

        $order->load(['items', 'payments', 'statusHistories']);
        $payment = $order->payments->sortByDesc('id')->first();
        $gateway = $payment ? $gateways->gateway($payment->method) : null;
        $unpaid = $payment && $payment->status !== PaymentStatus::Paid && $order->status !== OrderStatus::Cancelled;

        return view('client.orders.show', [
            'order' => $order,
            'payment' => $payment,
            // Bank details are static text: rebuilt on demand instead of stored.
            'transferInstructions' => $unpaid && $payment->method === PaymentMethod::BankTransfer && $gateway->isConfigured()
                ? $gateway->initiate($payment, '')->instructions
                : null,
            'canPayOnline' => $unpaid && $gateway->isOnline() && $gateway->isConfigured()
                && $order->status === OrderStatus::Pending
                && in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Failed], true),
            'canCancel' => request()->user()->id === $order->user_id && request()->user()->can('cancel', $order),
        ]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        // Staff go through the admin screen; this endpoint is only for the customer who owns the order.
        abort_unless($order->user_id === $request->user()->id, 403);
        $this->authorize('cancel', $order);

        $orders->transition($order, OrderStatus::Cancelled, $request->user(), 'Khách huỷ đơn');

        return back()->with('status', 'Đã huỷ đơn hàng.');
    }
}
