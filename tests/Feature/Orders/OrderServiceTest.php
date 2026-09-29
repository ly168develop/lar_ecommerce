<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Notifications\OrderStatusChanged;
use App\Services\Cart\PriceCalculator;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class OrderServiceTest extends OrderTestCase
{
    private function service(): OrderService
    {
        return app(OrderService::class);
    }

    public function test_full_lifecycle_records_history_audit_and_notifications_and_settles_cod(): void
    {
        $order = $this->placeOrder();

        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping, OrderStatus::Delivered] as $step) {
            $order = $this->service()->transition($order, $step, $this->manager, "→ {$step->value}");
        }

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentStatus::Paid, $order->payments()->first()->status);
        $this->assertSame(5, $order->statusHistories()->count());
        $this->assertSame(4, AuditLog::where('action', 'status_change')->where('entity_id', $order->id)->count());
        Notification::assertSentToTimes($this->owner, OrderStatusChanged::class, 4);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'from_status' => 'shipping', 'to_status' => 'delivered', 'changed_by' => $this->manager->id]);
    }

    public function test_invalid_transitions_are_rejected_without_side_effects(): void
    {
        $order = $this->placeOrder();

        foreach ([OrderStatus::Delivered, OrderStatus::Shipping, OrderStatus::Refunded, OrderStatus::Pending] as $bad) {
            try {
                $this->service()->transition($order, $bad, $this->manager);
                $this->fail("pending → {$bad->value} should be refused");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('notice', $e->errors());
            }
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(1, $order->statusHistories()->count());
    }

    public function test_final_states_cannot_move(): void
    {
        $order = $this->placeOrder();
        $this->service()->transition($order, OrderStatus::Cancelled, $this->manager);

        $this->expectException(ValidationException::class);
        $this->service()->transition($order, OrderStatus::Confirmed, $this->manager);
    }

    public function test_cancelling_restores_stock_reverts_coupon_and_closes_the_payment(): void
    {
        $product = $this->product(100000, 10);
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'SALE10', 'usage_limit' => 5]);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 3]);
        $this->actingAs($this->owner)->post('/cart/coupon', ['coupon' => 'SALE10']);
        $total = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $this->owner)->total;
        $this->actingAs($this->owner)->post('/checkout', $this->checkoutPayload($total))->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame(7, Inventory::firstOrFail()->quantity);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $cancelled = $this->service()->transition($order, OrderStatus::Cancelled, $this->manager, 'Khách đổi ý');

        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame(10, Inventory::firstOrFail()->quantity);
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'cancel', 'quantity_change' => 3, 'reference_id' => $order->id]);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertDatabaseMissing('coupon_usages', ['order_id' => $order->id]);
        $this->assertSame(PaymentStatus::Failed, $order->payments()->first()->status);
    }

    public function test_cancelling_a_variant_order_restocks_the_variant(): void
    {
        [$product, $variant] = $this->variantProduct(100000, 5);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 2]);
        $total = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $this->owner)->total;
        $this->actingAs($this->owner)->post('/checkout', $this->checkoutPayload($total));
        $order = Order::firstOrFail();

        $this->service()->transition($order, OrderStatus::Cancelled, $this->manager);

        $this->assertSame(5, Inventory::where('variant_id', $variant->id)->value('quantity'));
    }

    public function test_cancelling_when_the_product_was_deleted_still_works(): void
    {
        $product = $this->product(100000, 10);
        $order = $this->placeOrder(product: $product);
        $product->delete();

        $this->service()->transition($order, OrderStatus::Cancelled, $this->manager);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        // Stock of a soft-deleted product is still returned to its own inventory row.
        $this->assertSame(10, Inventory::firstOrFail()->quantity);
    }

    public function test_refund_after_delivery_returns_stock_and_records_the_refund(): void
    {
        $product = $this->product(100000, 10);
        $order = $this->placeOrder(product: $product, qty: 4);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping, OrderStatus::Delivered] as $step) {
            $order = $this->service()->transition($order, $step, $this->manager);
        }
        $this->assertSame(6, Inventory::firstOrFail()->quantity);

        $order = $this->service()->transition($order, OrderStatus::Refunded, $this->manager, 'Hàng lỗi');

        $this->assertSame(10, Inventory::firstOrFail()->quantity);
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'return', 'quantity_change' => 4]);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertDatabaseHas('payment_transactions', ['type' => 'refund', 'amount' => $order->grand_total]);
    }

    public function test_cancelling_a_paid_order_flags_it_for_refund_then_staff_records_it(): void
    {
        $order = $this->placeOrder(method: 'bank_transfer');
        app(PaymentService::class)->markPaidManually($order->payments()->first(), $this->manager, 'Đã nhận CK');

        $order = $this->service()->transition($order->fresh(), OrderStatus::Cancelled, $this->manager);

        $this->assertTrue($order->needsRefund());
        $this->assertSame(PaymentStatus::Paid, $order->payments()->first()->status, 'money is still held until the refund is recorded');

        app(PaymentService::class)->recordRefund($order->payments()->first(), $this->manager, 'Đã CK lại');

        $this->assertFalse($order->fresh()->needsRefund());
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_refunding_needs_a_paid_payment(): void
    {
        $order = $this->placeOrder();

        $this->expectException(ValidationException::class);
        app(PaymentService::class)->recordRefund($order->payments()->first(), $this->manager);
    }

    public function test_a_late_payment_after_cancellation_marks_the_order_as_needing_a_refund(): void
    {
        $this->configureVnpay();
        $order = $this->placeOrder(method: 'vnpay');
        $payment = $order->payments()->first();
        $reference = $payment->transactions()->where('type', 'charge')->value('provider_ref');
        $this->service()->transition($order, OrderStatus::Cancelled, $this->manager);

        $params = ['vnp_Amount' => $order->grand_total * 100, 'vnp_ResponseCode' => '00', 'vnp_TmnCode' => 'TESTCODE', 'vnp_TransactionNo' => '77', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $reference];
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $this->get('/webhooks/payments/vnpay?'.$query.'&vnp_SecureHash='.hash_hmac('sha512', $query, 'vnpay-test-secret'))->assertOk();

        $this->assertTrue($order->fresh()->needsRefund());
    }

    public function test_notification_is_stored_for_in_app_display(): void
    {
        Notification::fake();
        $order = $this->placeOrder();

        $this->service()->transition($order, OrderStatus::Confirmed, $this->manager, 'Đã xác nhận với khách');

        Notification::assertSentTo($this->owner, OrderStatusChanged::class, function (OrderStatusChanged $n) use ($order) {
            $data = $n->toArray($this->owner);

            return $n->via($this->owner) === ['database', 'mail']
                && $data['order_code'] === $order->code && $data['status'] === 'confirmed' && $data['note'] === 'Đã xác nhận với khách';
        });
    }

    public function test_only_one_of_two_racing_cancellations_restocks(): void
    {
        $product = $this->product(100000, 10);
        $order = $this->placeOrder(product: $product, qty: 3);
        $stale = Order::find($order->id); // a second actor holding the old, still-pending copy

        $this->service()->transition($order, OrderStatus::Cancelled, $this->manager);

        try {
            $this->service()->transition($stale, OrderStatus::Cancelled, $this->admin);
            $this->fail('second cancellation must be refused');
        } catch (ValidationException) {
        }

        $this->assertSame(10, Inventory::firstOrFail()->quantity);
        $this->assertSame(1, InventoryTransaction::where('type', 'cancel')->count());
    }
}
