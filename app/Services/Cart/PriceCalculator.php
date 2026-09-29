<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\ActiveStatus;
use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use App\Services\CouponService;
use App\Services\SettingsService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for what a cart costs. The cart page and checkout both call this,
 * so prices, discounts, shipping and stock are always recomputed on the server from the
 * live catalog — the `unit_price_snapshot` stored on cart items is display-only.
 */
class PriceCalculator
{
    public function __construct(private readonly CouponService $coupons, private readonly SettingsService $settings) {}

    public function summarize(Cart $cart, ?User $user = null): CartSummary
    {
        $items = $cart->items()->with(['product.category', 'product.primaryImage', 'variant'])->orderBy('id')->get();
        $stock = $this->stock($items);

        $lines = $items->map(function (CartItem $item) use ($stock) {
            $product = $item->product;
            $variant = $item->variant;
            $purchasable = $this->purchasable($product, $item);

            $available = $purchasable ? ($stock[$item->product_id.':'.($item->variant_id ?? 0)] ?? 0) : 0;
            $unit = $purchasable ? ($variant ? $variant->effectivePrice($product) : $product->currentPrice()) : 0;
            $list = $purchasable ? ($variant ? $variant->listPrice($product) : $product->price) : 0;

            return new CartLine($item, $product, $variant, $unit, $list, $item->quantity, $available, $purchasable);
        })->values();

        $subtotal = (int) $lines->filter(fn (CartLine $l) => $l->purchasable)->sum(fn (CartLine $l) => $l->lineTotal());

        [$coupon, $couponError, $discount] = $this->resolveCoupon($cart, $subtotal, $user);

        $goods = $subtotal - $discount;
        $shipping = $this->shipping($goods, $subtotal);
        $total = $goods + $shipping;

        return new CartSummary($lines, $subtotal, $discount, $shipping, $this->includedTax($total), $total, $coupon, $couponError);
    }

    /** VAT portion contained in a VAT-inclusive amount. */
    public function includedTax(int $inclusive): int
    {
        $rate = (float) config('shop.tax.rate');

        return $rate > 0 ? (int) round($inclusive * $rate / (1 + $rate)) : 0;
    }

    private function shipping(int $goods, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        return $goods >= $this->settings->int('shipping.free_threshold') ? 0 : $this->settings->int('shipping.flat_rate');
    }

    /** @return array{0: ?Coupon, 1: ?string, 2: int} */
    private function resolveCoupon(Cart $cart, int $subtotal, ?User $user): array
    {
        $coupon = $cart->coupon;

        if ($coupon === null || $subtotal <= 0) {
            return [$coupon, null, 0];
        }

        try {
            $this->coupons->assertUsable($coupon, $subtotal, $user);
        } catch (ValidationException $e) {
            return [null, $e->errors()['coupon'][0], 0];
        }

        return [$coupon, null, $this->coupons->discountFor($coupon, $subtotal)];
    }

    private function purchasable(?Product $product, CartItem $item): bool
    {
        if ($product === null
            || $product->status !== ProductStatus::Active
            || $product->category === null
            || $product->category->status !== ActiveStatus::Active) {
            return false;
        }

        if ($product->has_variants) {
            return $item->variant !== null && $item->variant->is_active && $item->variant->product_id === $product->id;
        }

        return $item->variant_id === null;
    }

    /**
     * Available quantity keyed "productId:variantId" (0 for no variant).
     *
     * @param  Collection<int, CartItem>  $items
     * @return array<string, int>
     */
    private function stock(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        return Inventory::query()
            ->whereIn('product_id', $items->pluck('product_id')->unique())
            ->get()
            ->mapWithKeys(fn (Inventory $i) => [$i->product_id.':'.($i->variant_id ?? 0) => $i->available()])
            ->all();
    }
}
