<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Services\Cart\PriceCalculator;
use App\Services\InventoryService;
use Illuminate\Support\Facades\Notification;

class CheckoutTest extends ShopTestCase
{
    private function fill(User $user, $product, int $qty, $variant = null): int
    {
        $this->actingAs($user)->post('/cart/items', ['product_id' => $product->id, 'variant_id' => $variant?->id, 'quantity' => $qty]);

        return app(PriceCalculator::class)->summarize(Cart::where('user_id', $user->id)->firstOrFail(), $user)->total;
    }

    public function test_checkout_requires_login_and_verified_email(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->post('/checkout', [])->assertRedirect(route('login'));

        $this->actingAs($this->customer(['email_verified_at' => null]))->get('/checkout')->assertRedirect(route('verification.notice'));
    }

    public function test_empty_cart_redirects_back_to_cart(): void
    {
        $this->actingAs($this->customer())->get('/checkout')->assertRedirect(route('cart.show'));
    }

    public function test_checkout_page_lists_cart_totals_and_saved_addresses(): void
    {
        $user = $this->customer();
        Address::create(['user_id' => $user->id, 'recipient_name' => 'Chị Lan', 'phone' => '0900000001', 'line1' => '9 Nguyễn Huệ', 'city' => 'Hà Nội', 'is_default' => true]);
        $product = $this->product(100000, 10);
        $this->fill($user, $product, 2);

        $this->actingAs($user)->get('/checkout')->assertOk()->assertSee('Chị Lan')->assertSee('230.000 ₫')
            ->assertSee('name="expected_total" value="230000"', false)->assertSee('Thanh toán khi nhận hàng');
    }

    public function test_places_order_with_snapshot_stock_payment_history_and_clears_cart(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10, ['name' => 'Ghế xoay', 'sku' => 'GHE-9']);
        $total = $this->fill($user, $product, 3);

        $response = $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['note' => 'Giao giờ hành chính']));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $order->code);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame([300000, 0, 30000, 330000], [$order->subtotal, $order->discount_total, $order->shipping_total, $order->grand_total]);
        $this->assertSame(30000, $order->tax_total);
        $this->assertSame('1 Lê Lợi', $order->shipping_address['line1']);
        $this->assertSame('Giao giờ hành chính', $order->note);

        $item = $order->items()->firstOrFail();
        $this->assertSame(['Ghế xoay', 'GHE-9', 100000, 3, 300000], [$item->product_name, $item->sku, $item->unit_price, $item->quantity, $item->line_total]);

        $this->assertSame(7, Inventory::firstOrFail()->quantity);
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'sale', 'quantity_change' => -3, 'reference_type' => Order::class, 'reference_id' => $order->id]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'cod', 'status' => 'pending', 'amount' => 330000]);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending']);
        $this->assertSame(0, CartItem::count());
        Notification::assertSentTo($user, OrderPlaced::class);
    }

    public function test_order_snapshot_survives_later_price_changes_and_deletion(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total));

        $product->update(['price' => 999999, 'name' => 'Tên mới']);
        $product->delete();

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertSame(100000, $item->unit_price);
        $this->assertNotSame('Tên mới', $item->product_name);
        $this->actingAs($user)->get('/orders/'.Order::firstOrFail()->code)->assertOk()->assertSee($item->product_name);
    }

    public function test_variant_purchase_deducts_variant_stock(): void
    {
        $user = $this->customer();
        [$product, $variant] = $this->variantProduct(100000, 5);
        $total = $this->fill($user, $product, 2, $variant);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total))->assertSessionHasNoErrors();

        $this->assertSame(3, Inventory::where('variant_id', $variant->id)->value('quantity'));
        $this->assertSame($variant->id, Order::firstOrFail()->items()->firstOrFail()->variant_id);
        $this->assertEquals($variant->options, Order::firstOrFail()->items()->firstOrFail()->options);
    }

    public function test_server_recalculates_prices_ignoring_tampered_totals(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $this->fill($user, $product, 1);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload(1 /* attacker-chosen */))
            ->assertSessionHasErrors('notice');

        $this->assertSame(0, Order::count());
        $this->assertSame(10, Inventory::firstOrFail()->quantity);
        $this->assertSame(1, CartItem::count());
    }

    public function test_price_change_between_page_and_submit_is_caught(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);
        $product->update(['price' => 150000]);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total))->assertSessionHasErrors('notice');
        $this->assertSame(0, Order::count());
    }

    public function test_cannot_oversell_and_failed_checkout_leaves_everything_untouched(): void
    {
        $alice = $this->customer();
        $bob = $this->customer();
        $plenty = $this->product(50000, 10);
        $scarce = $this->product(100000, 1);

        $aliceTotal = $this->fill($alice, $scarce, 1);
        $this->fill($bob, $plenty, 2);
        $this->fill($bob, $scarce, 1);
        $bobTotal = app(PriceCalculator::class)->summarize(Cart::where('user_id', $bob->id)->firstOrFail(), $bob)->total;

        $this->actingAs($alice)->post('/checkout', $this->checkoutPayload($aliceTotal))->assertSessionHasNoErrors();
        $this->assertSame(0, Inventory::where('product_id', $scarce->id)->value('quantity'));

        // Bob's cart now contains an item that just sold out; the whole checkout must fail atomically.
        $this->actingAs($bob)->post('/checkout', $this->checkoutPayload($bobTotal))->assertSessionHasErrors('notice');

        $this->assertSame(1, Order::count());
        $this->assertSame(10, Inventory::where('product_id', $plenty->id)->value('quantity'));
        $this->assertSame(2, CartItem::where('cart_id', Cart::where('user_id', $bob->id)->value('id'))->count());
    }

    public function test_stock_lost_after_pricing_rolls_back_earlier_lines(): void
    {
        // Simulates the race: pricing sees stock, the locked deduction finds none.
        $user = $this->customer();
        $a = $this->product(50000, 5);
        $b = $this->product(50000, 5);
        $this->fill($user, $a, 2);
        $total = $this->fill($user, $b, 2);

        $inventory = app(InventoryService::class);
        $mock = \Mockery::mock(InventoryService::class)->makePartial();
        $mock->shouldReceive('sell')->andReturnUsing(function ($product, $variant, $qty, $ref) use ($inventory, $b) {
            if ($product->id === $b->id) {
                throw new InsufficientStockException(0, $qty);
            }

            return $inventory->sell($product, $variant, $qty, $ref);
        });
        $this->app->instance(InventoryService::class, $mock);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total))->assertSessionHasErrors('notice');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());
        $this->assertSame(5, Inventory::where('product_id', $a->id)->value('quantity'));
        $this->assertSame(0, InventoryTransaction::where('type', 'sale')->count());
        $this->assertSame(2, CartItem::count());
    }

    public function test_coupon_is_applied_counted_and_recorded(): void
    {
        $user = $this->customer();
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'SALE10', 'usage_limit' => 5]);
        $product = $this->product(100000, 10);
        $this->fill($user, $product, 2);
        $this->actingAs($user)->post('/cart/coupon', ['coupon' => 'SALE10']);
        $total = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user)->total;

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total))->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame([20000, 210000, 'SALE10'], [$order->discount_total, $order->grand_total, $order->coupon_code]);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_usages', ['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $order->id]);
        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    public function test_coupon_usage_limit_is_enforced_at_order_time(): void
    {
        $first = $this->customer();
        $second = $this->customer();
        Coupon::factory()->create(['code' => 'ONLY1', 'usage_limit' => 1]);
        $product = $this->product(100000, 10);

        foreach ([$first, $second] as $user) {
            $this->fill($user, $product, 1);
            $this->actingAs($user)->post('/cart/coupon', ['coupon' => 'ONLY1']);
        }
        // Second customer applied the code while it was still free; the limit is re-checked under lock at checkout.
        $firstTotal = app(PriceCalculator::class)->summarize(Cart::where('user_id', $first->id)->firstOrFail(), $first)->total;
        $secondTotal = app(PriceCalculator::class)->summarize(Cart::where('user_id', $second->id)->firstOrFail(), $second)->total;

        $this->actingAs($first)->post('/checkout', $this->checkoutPayload($firstTotal))->assertSessionHasNoErrors();
        $this->actingAs($second)->post('/checkout', $this->checkoutPayload($secondTotal))->assertSessionHasErrors('notice');

        $this->assertSame(1, Order::count());
        $this->assertSame(1, Coupon::firstOrFail()->used_count);
        $this->assertSame(10 - 1, Inventory::firstOrFail()->quantity);
    }

    public function test_saved_address_is_used_and_new_address_can_be_saved(): void
    {
        $user = $this->customer();
        $saved = Address::create(['user_id' => $user->id, 'recipient_name' => 'Anh Bình', 'phone' => '0900000002', 'line1' => '5 Trần Phú', 'city' => 'Đà Nẵng']);
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['address' => null, 'address_id' => $saved->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame('5 Trần Phú', Order::firstOrFail()->shipping_address['line1']);
        $this->assertSame(1, $user->addresses()->count());

        $total = $this->fill($user, $product, 1);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['save_address' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(2, $user->addresses()->count());
    }

    public function test_cannot_use_another_customers_saved_address(): void
    {
        $user = $this->customer();
        $other = Address::create(['user_id' => $this->customer()->id, 'recipient_name' => 'Người lạ', 'phone' => '0900000003', 'line1' => 'Bí mật', 'city' => 'X']);
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['address' => null, 'address_id' => $other->id]))
            ->assertSessionHasErrors('address_id');
        $this->assertSame(0, Order::count());
    }

    public function test_validation(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['address' => ['recipient_name' => 'A']]))
            ->assertSessionHasErrors(['address.phone', 'address.line1', 'address.city']);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['customer_email' => 'not-an-email']))->assertSessionHasErrors('customer_email');
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['payment_method' => 'bitcoin']))->assertSessionHasErrors('payment_method');
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['payment_method' => 'stripe']))->assertSessionHasErrors('payment_method');
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, ['note' => str_repeat('x', 501)]))->assertSessionHasErrors('note');
        $this->assertSame(0, Order::count());
    }

    public function test_heavy_cart_activity_does_not_throttle_checkout(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 50);

        foreach (range(1, 15) as $i) {
            $this->actingAs($user)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasNoErrors();
        }
        $total = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user)->total;

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total))->assertRedirect(route('orders.show', Order::firstOrFail()));
    }

    public function test_double_submit_creates_one_order(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);
        $payload = $this->checkoutPayload($total);

        $this->actingAs($user)->post('/checkout', $payload)->assertSessionHasNoErrors();
        $this->actingAs($user)->post('/checkout', $payload)->assertSessionHasErrors('notice');

        $this->assertSame(1, Order::count());
        $this->assertSame(9, Inventory::firstOrFail()->quantity);
    }

    public function test_mass_assignment_of_order_fields_is_ignored(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $total = $this->fill($user, $product, 1);

        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($total, [
            'grand_total' => 1, 'status' => 'delivered', 'payment_status' => 'paid', 'user_id' => 999, 'shipping_total' => 0,
        ]));

        $order = Order::firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame($total, $order->grand_total);
    }

    // --- orders (customer side) ---

    public function test_customer_sees_only_their_own_orders(): void
    {
        $alice = $this->customer();
        $bob = $this->customer();
        $product = $this->product(100000, 10);
        $this->actingAs($alice)->post('/checkout', $this->checkoutPayload($this->fill($alice, $product, 1)));
        $aliceOrder = Order::firstOrFail();

        $this->actingAs($alice)->get('/orders')->assertOk()->assertSee($aliceOrder->code);
        $this->actingAs($bob)->get('/orders')->assertOk()->assertDontSee($aliceOrder->code)->assertSee('chưa có đơn hàng');
        $this->actingAs($bob)->get("/orders/{$aliceOrder->code}")->assertForbidden();
    }

    public function test_guests_cannot_view_orders(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($this->fill($user, $product, 1)));
        $code = Order::firstOrFail()->code;
        auth()->logout();
        $this->flushSession();

        $this->get("/orders/{$code}")->assertRedirect(route('login'));
        $this->get('/orders')->assertRedirect(route('login'));
    }

    public function test_order_detail_page(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($this->fill($user, $product, 2)));
        $order = Order::firstOrFail();

        $this->actingAs($user)->get("/orders/{$order->code}")->assertOk()
            ->assertSee($order->code)->assertSee('Chờ xác nhận')->assertSee('230.000 ₫')->assertSee('Khách đặt hàng')
            ->assertSee('1 Lê Lợi')->assertSee('Thanh toán khi nhận hàng');
    }

    public function test_order_confirmation_email_content(): void
    {
        $user = $this->customer();
        $product = $this->product(100000, 10, ['name' => 'Bàn học']);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($this->fill($user, $product, 1)));

        Notification::assertSentTo($user, OrderPlaced::class, function (OrderPlaced $n) use ($user) {
            $mail = $n->toMail($user);

            return str_contains($mail->subject, $n->order->code)
                && collect($mail->introLines)->contains(fn ($l) => str_contains($l, 'Bàn học'));
        });
    }
}
