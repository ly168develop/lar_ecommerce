<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderActionRequest;
use App\Models\Order;
use App\Repositories\OrderRepository;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, OrderRepository $orders): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', array_column(OrderStatus::cases(), 'value'))],
            'payment_status' => ['nullable', 'in:'.implode(',', array_column(PaymentStatus::cases(), 'value'))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]) + ['needs_refund' => $request->boolean('needs_refund')];

        return view('admin.orders.index', ['orders' => $orders->paginateForAdmin($filters), 'filters' => $filters]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'payments.transactions', 'statusHistories.changedBy', 'user:id,name,email', 'coupon:id,code']);
        $payment = $order->payments->sortByDesc('id')->first();

        return view('admin.orders.show', [
            'order' => $order,
            'payment' => $payment,
            'transitions' => $order->status->allowedTransitions(),
        ]);
    }

    /** Move the order along its lifecycle. Cancel and refund need their own permissions. */
    public function status(OrderActionRequest $request, Order $order, OrderService $service): RedirectResponse
    {
        $to = OrderStatus::from($request->validated('status'));

        match ($to) {
            OrderStatus::Cancelled => $this->authorize('orders.cancel'),
            OrderStatus::Refunded => $this->authorize('orders.refund'),
            default => null,
        };

        $service->transition($order, $to, $request->user(), $request->validated('note'));

        return back()->with('status', "Đơn hàng đã chuyển sang “{$to->label()}”.");
    }

    /** Staff confirms the money arrived (bank transfer, COD collected early…). */
    public function markPaid(OrderActionRequest $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $payment = $order->payments()->latest('id')->first();

        if ($payment === null || $order->status === OrderStatus::Cancelled || $order->status === OrderStatus::Refunded) {
            throw ValidationException::withMessages(['notice' => 'Không thể xác nhận thanh toán cho đơn này.']);
        }

        $payments->markPaidManually($payment, $request->user(), $request->validated('note'));

        return back()->with('status', 'Đã ghi nhận thanh toán.');
    }

    /** Record that a paid order's money was returned to the customer (e.g. a cancelled paid order). */
    public function refund(OrderActionRequest $request, Order $order, PaymentService $payments, PaymentManager $gateways): RedirectResponse
    {
        $this->authorize('orders.refund');

        $payment = $order->payments()->latest('id')->first();
        if ($payment === null || $payment->status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['notice' => 'Đơn hàng không có khoản thanh toán nào để hoàn.']);
        }

        $payments->recordRefund($payment, $request->user(), $request->validated('note'));

        return back()->with('status', 'Đã ghi nhận hoàn tiền. '.$gateways->gateway($payment->method)->refund($payment, $payment->amount)->message);
    }
}
