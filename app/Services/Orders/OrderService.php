<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every order status change goes through here so that the state machine, stock, coupon,
 * payment side effects, history, audit trail and customer notification never drift apart.
 *
 * Lock order is payment rows first, then the order row — the same order PaymentService uses —
 * so a payment webhook and a staff action on the same order cannot deadlock.
 */
class OrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PaymentService $payments,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  User|null  $by  null = the system (automatic expiry)
     *
     * @throws ValidationException when the transition is not allowed from the current status
     */
    public function transition(Order $order, OrderStatus $to, ?User $by = null, ?string $note = null): Order
    {
        $order = DB::transaction(function () use ($order, $to, $by, $note): Order {
            Payment::where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            $order = Order::with(['items', 'payments'])->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'notice' => "Không thể chuyển đơn từ “{$from->label()}” sang “{$to->label()}”.",
                ]);
            }

            $order->status = $to;
            if ($to === OrderStatus::Cancelled) {
                $order->cancelled_at = now();
            }
            $order->save();

            match ($to) {
                OrderStatus::Cancelled => $this->onCancelled($order),
                OrderStatus::Delivered => $this->onDelivered($order, $by),
                OrderStatus::Refunded => $this->onRefunded($order, $by, $note),
                default => null,
            };

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $by?->id,
            ]);
            $this->audit->record('status_change', $order, ['status' => $from->value], ['status' => $to->value, 'note' => $note]);

            return $order->refresh();
        });

        $order->user?->notify(new OrderStatusChanged($order, $note));

        return $order;
    }

    /** Stock and coupon go back; an unpaid payment attempt is closed. Paid money is refunded separately. */
    private function onCancelled(Order $order): void
    {
        foreach ($order->items as $item) {
            $this->restock($item, $order, returned: false);
        }

        if ($order->coupon_id) {
            CouponUsage::where('order_id', $order->id)->delete();
            Coupon::whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        }

        foreach ($order->payments as $payment) {
            $this->payments->voidUnpaid($payment);
        }
    }

    /** COD is collected at the door, so delivery settles it. */
    private function onDelivered(Order $order, ?User $by): void
    {
        foreach ($order->payments as $payment) {
            if ($payment->method === PaymentMethod::Cod && $payment->status !== PaymentStatus::Paid) {
                $this->payments->markPaidManually($payment, $by, 'Thu tiền khi giao hàng');
            }
        }
    }

    /** Goods came back and the money is returned. */
    private function onRefunded(Order $order, ?User $by, ?string $note): void
    {
        foreach ($order->items as $item) {
            $this->restock($item, $order, returned: true);
        }

        foreach ($order->payments as $payment) {
            if ($payment->status === PaymentStatus::Paid) {
                $this->payments->recordRefund($payment, $by, $note);
            }
        }
    }

    private function restock(OrderItem $item, Order $order, bool $returned): void
    {
        // Products/variants removed since the order was placed cannot be restocked.
        $product = $item->product_id ? Product::withTrashed()->find($item->product_id) : null;
        if ($product === null) {
            return;
        }

        $variant = $item->variant_id ? ProductVariant::withTrashed()->find($item->variant_id) : null;

        $returned
            ? $this->inventory->restockReturned($product, $variant, $item->quantity, $order)
            : $this->inventory->restockCancelled($product, $variant, $item->quantity, $order);
    }
}
