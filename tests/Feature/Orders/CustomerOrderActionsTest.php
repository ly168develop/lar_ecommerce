<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class CustomerOrderActionsTest extends OrderTestCase
{
    public function test_owner_cancels_a_pending_order_and_stock_returns(): void
    {
        $product = $this->product(100000, 10);
        $order = $this->placeOrder(product: $product, qty: 4);
        $this->assertSame(6, Inventory::firstOrFail()->quantity);

        $this->actingAs($this->owner)->get("/orders/{$order->code}")->assertSee('Huỷ đơn hàng');
        $this->actingAs($this->owner)->post("/orders/{$order->code}/cancel")->assertSessionHas('status');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, Inventory::firstOrFail()->quantity);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'to_status' => 'cancelled', 'note' => 'Khách huỷ đơn', 'changed_by' => $this->owner->id]);
    }

    public function test_cannot_cancel_once_confirmed_or_after_payment(): void
    {
        $confirmed = $this->placeOrder();
        app(OrderService::class)->transition($confirmed, OrderStatus::Confirmed, $this->manager);
        $this->actingAs($this->owner)->post("/orders/{$confirmed->code}/cancel")->assertForbidden();
        $this->actingAs($this->owner)->get("/orders/{$confirmed->code}")->assertDontSee('Huỷ đơn hàng');

        $paid = $this->placeOrder(method: 'bank_transfer');
        app(PaymentService::class)->markPaidManually($paid->payments()->first(), $this->manager);
        $this->actingAs($this->owner)->post("/orders/{$paid->code}/cancel")->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $paid->fresh()->status);
    }

    public function test_online_order_awaiting_payment_can_be_cancelled(): void
    {
        $this->configureVnpay();
        $order = $this->placeOrder(method: 'vnpay');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        $this->actingAs($this->owner)->post("/orders/{$order->code}/cancel")->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->actingAs($this->owner)->post("/orders/{$order->code}/pay")->assertSessionHasErrors('notice');
    }

    public function test_others_and_even_staff_cannot_use_the_customer_cancel_endpoint(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->customer())->post("/orders/{$order->code}/cancel")->assertForbidden();
        $this->actingAs($this->admin)->post("/orders/{$order->code}/cancel")->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_cancel_needs_login(): void
    {
        $order = $this->placeOrder();
        auth()->logout();
        $this->flushSession();

        $this->post("/orders/{$order->code}/cancel")->assertRedirect(route('login'));
    }

    // --- automatic expiry ---

    private function ageOrder(Order $order, int $minutes): void
    {
        Order::whereKey($order->id)->update(['placed_at' => now()->subMinutes($minutes)]);
    }

    public function test_expiry_cancels_stale_online_and_transfer_orders_only(): void
    {
        $this->configureVnpay();
        $product = $this->product(100000, 20);
        $staleOnline = $this->placeOrder(product: $product, qty: 1, method: 'vnpay');
        $freshOnline = $this->placeOrder(product: $product, qty: 1, method: 'vnpay');
        $staleTransfer = $this->placeOrder(product: $product, qty: 1, method: 'bank_transfer');
        $freshTransfer = $this->placeOrder(product: $product, qty: 1, method: 'bank_transfer');
        $oldCod = $this->placeOrder(product: $product, qty: 1);
        $paidTransfer = $this->placeOrder(product: $product, qty: 1, method: 'bank_transfer');
        app(PaymentService::class)->markPaidManually($paidTransfer->payments()->first(), $this->manager);

        $this->ageOrder($staleOnline, 121);
        $this->ageOrder($freshOnline, 119);
        $this->ageOrder($staleTransfer, 73 * 60);
        $this->ageOrder($freshTransfer, 71 * 60);
        $this->ageOrder($oldCod, 30 * 24 * 60);
        $this->ageOrder($paidTransfer, 30 * 24 * 60);

        Artisan::call('orders:cancel-expired');

        $status = fn (Order $o) => $o->fresh()->status;
        $this->assertSame(OrderStatus::Cancelled, $status($staleOnline));
        $this->assertSame(OrderStatus::Pending, $status($freshOnline));
        $this->assertSame(OrderStatus::Cancelled, $status($staleTransfer));
        $this->assertSame(OrderStatus::Pending, $status($freshTransfer));
        $this->assertSame(OrderStatus::Pending, $status($oldCod));
        $this->assertSame(OrderStatus::Pending, $status($paidTransfer));
        $this->assertSame(20 - 6 + 2, Inventory::firstOrFail()->quantity);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $staleOnline->id, 'to_status' => 'cancelled', 'changed_by' => null]);
    }

    public function test_expiry_is_safe_to_run_repeatedly(): void
    {
        $this->configureVnpay();
        $order = $this->placeOrder(method: 'vnpay');
        $this->ageOrder($order, 500);

        Artisan::call('orders:cancel-expired');
        Artisan::call('orders:cancel-expired');

        $this->assertSame(1, $order->statusHistories()->where('to_status', 'cancelled')->count());
    }

    // --- in-app notifications ---

    private function notify(User $user, string $code, bool $read = false): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'App\\Notifications\\OrderStatusChanged',
            'data' => ['order_code' => $code, 'message' => "Đơn hàng {$code}: Đã xác nhận", 'note' => null, 'status' => 'confirmed'],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_notifications_page_lists_marks_read_and_links_to_the_order(): void
    {
        $order = $this->placeOrder();
        $mine = $this->notify($this->owner, $order->code);

        $this->actingAs($this->owner)->get('/notifications')->assertOk()->assertSee("Đơn hàng {$order->code}: Đã xác nhận");
        $this->actingAs($this->owner)->get('/')->assertSee('Thông báo (1 chưa đọc)');

        $this->actingAs($this->owner)->post("/notifications/{$mine->id}/read")->assertRedirect(route('orders.show', $order));

        $this->assertNotNull($mine->fresh()->read_at);
        $this->actingAs($this->owner)->get('/')->assertDontSee('chưa đọc');
    }

    public function test_notifications_are_private_and_read_all_works(): void
    {
        $other = $this->customer();
        $theirs = $this->notify($other, 'ORD-X');
        $a = $this->notify($this->owner, 'ORD-A');
        $b = $this->notify($this->owner, 'ORD-B');

        $this->actingAs($this->owner)->post("/notifications/{$theirs->id}/read")->assertNotFound();
        $this->actingAs($this->owner)->get('/notifications')->assertDontSee('ORD-X');

        $this->actingAs($this->owner)->post('/notifications/read-all')->assertRedirect();
        $this->assertNotNull($a->fresh()->read_at);
        $this->assertNotNull($b->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);
    }

    public function test_notifications_need_login(): void
    {
        $this->get('/notifications')->assertRedirect(route('login'));
    }
}
