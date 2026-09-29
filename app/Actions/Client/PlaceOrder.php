<?php

declare(strict_types=1);

namespace App\Actions\Client;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Services\Cart\CartLine;
use App\Services\Cart\CartService;
use App\Services\Cart\PriceCalculator;
use App\Services\CouponService;
use App\Services\InventoryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns the customer's cart into an order — atomically.
 *
 * Everything (pricing, coupon, order + items, stock deduction, payment row, history, cart
 * clearing) happens in one transaction. Prices, discount, shipping and stock are recomputed
 * here on the server; nothing the browser sent except the chosen address/contact/payment
 * method is trusted. Stock rows are locked by InventoryService (product row first, lines in
 * id order), so concurrent checkouts serialise instead of overselling or deadlocking.
 */
class PlaceOrder
{
    public function __construct(
        private readonly PriceCalculator $calculator,
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly CartService $carts,
    ) {}

    /**
     * @param  array<string, mixed>  $shipping  recipient_name, phone, line1, line2?, ward?, district?, city, province?, postal_code?
     * @param  array{name: string, email: string, phone: string}  $contact
     *
     * @throws ValidationException Customer-facing problems are raised under the `notice` key.
     */
    public function __invoke(
        User $user,
        array $shipping,
        array $contact,
        ?string $note,
        PaymentMethod $method,
        ?int $expectedTotal = null,
        bool $saveAddress = false,
    ): Order {
        $order = DB::transaction(function () use ($user, $shipping, $contact, $note, $method, $expectedTotal, $saveAddress): Order {
            $cart = Cart::where('user_id', $user->id)->lockForUpdate()->first();
            $summary = $cart ? $this->calculator->summarize($cart, $user) : null;

            if ($summary === null || $summary->isEmpty()) {
                $this->fail('Giỏ hàng của bạn đang trống.');
            }

            if ($blocking = $summary->lines->first(fn (CartLine $line) => $line->blocking())) {
                $this->fail("{$blocking->name()}: {$blocking->issue()}");
            }

            if ($summary->couponError !== null) {
                $this->fail("Mã giảm giá không còn hợp lệ: {$summary->couponError}");
            }

            if ($expectedTotal !== null && $expectedTotal !== $summary->total) {
                $this->fail('Giá hoặc phí vận chuyển đã thay đổi. Vui lòng kiểm tra lại đơn hàng trước khi đặt.');
            }

            if ($summary->coupon) {
                $this->consumeCoupon($summary->coupon, $summary->subtotal, $user);
            }

            $order = Order::create([
                'code' => $this->generateCode(),
                'user_id' => $user->id,
                'currency' => config('shop.currency'),
                'subtotal' => $summary->subtotal,
                'discount_total' => $summary->discount,
                'shipping_total' => $summary->shipping,
                'tax_total' => $summary->tax,
                'grand_total' => $summary->total,
                'coupon_id' => $summary->coupon?->id,
                'coupon_code' => $summary->coupon?->code,
                'shipping_address' => $shipping + ['country' => 'VN'],
                'customer_name' => $contact['name'],
                'customer_email' => $contact['email'],
                'customer_phone' => $contact['phone'],
                'note' => $note,
                'placed_at' => now(),
            ]);

            foreach ($summary->lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'variant_id' => $line->variant?->id,
                    'product_name' => $line->product->name,
                    'sku' => $line->sku(),
                    'options' => $line->variant?->options,
                    'unit_price' => $line->unitPrice,
                    'quantity' => $line->quantity,
                    'discount' => 0,
                    'line_total' => $line->lineTotal(),
                ]);
            }

            $this->deductStock($summary->lines->sortBy(fn (CartLine $l) => [$l->product->id, $l->variant?->id ?? 0])->values(), $order);

            if ($summary->coupon) {
                CouponUsage::create(['coupon_id' => $summary->coupon->id, 'user_id' => $user->id, 'order_id' => $order->id]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
                'note' => 'Khách đặt hàng',
                'changed_by' => $user->id,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount' => $order->grand_total,
                'currency' => $order->currency,
            ]);

            if ($saveAddress) {
                $user->addresses()->create($shipping + ['country' => 'VN', 'is_default' => ! $user->addresses()->exists()]);
            }

            $this->carts->clear($cart);

            return $order;
        });

        // Outside the transaction: a mail problem must never undo a paid-for order.
        $user->notify(new OrderPlaced($order));

        return $order->load('items');
    }

    /** @param  Collection<int, CartLine>  $lines */
    private function deductStock($lines, Order $order): void
    {
        foreach ($lines as $line) {
            try {
                $this->inventory->sell($line->product, $line->variant, $line->quantity, $order);
            } catch (InsufficientStockException $e) {
                $this->fail("{$line->name()}: chỉ còn {$e->available} sản phẩm trong kho.");
            }
        }
    }

    /** Lock the coupon row so concurrent orders cannot exceed its usage limit. */
    private function consumeCoupon(Coupon $coupon, int $subtotal, User $user): void
    {
        $locked = Coupon::whereKey($coupon->id)->lockForUpdate()->firstOrFail();

        try {
            $this->coupons->assertUsable($locked, $subtotal, $user);
        } catch (ValidationException $e) {
            $this->fail('Mã giảm giá không còn hợp lệ: '.$e->errors()['coupon'][0]);
        }

        $locked->increment('used_count');
    }

    private function generateCode(): string
    {
        do {
            $code = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('code', $code)->exists());

        return $code;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['notice' => $message]);
    }
}
