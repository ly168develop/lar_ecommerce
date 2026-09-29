<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Repositories\CatalogRepository;
use App\Services\CouponService;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cart persistence. Logged-in users have one cart (carts.user_id); guests get a cart whose id
 * is remembered in the session and merged into the user's cart on login.
 */
class CartService
{
    private const SESSION_KEY = 'cart_id';

    public function __construct(
        private readonly Session $session,
        private readonly CatalogRepository $catalog,
        private readonly CouponService $coupons,
    ) {}

    /** Existing cart for the visitor, or null (never creates). */
    public function find(?User $user): ?Cart
    {
        if ($user) {
            return Cart::where('user_id', $user->id)->first();
        }

        $id = $this->session->get(self::SESSION_KEY);

        return $id ? Cart::whereKey($id)->whereNull('user_id')->first() : null;
    }

    public function resolve(?User $user): Cart
    {
        if ($cart = $this->find($user)) {
            return $cart;
        }

        $cart = Cart::create(['user_id' => $user?->id, 'session_id' => $user ? null : $this->session->getId()]);

        if (! $user) {
            $this->session->put(self::SESSION_KEY, $cart->id);
        }

        return $cart;
    }

    public function count(?User $user): int
    {
        $cart = $this->find($user);

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /**
     * @throws ValidationException
     */
    public function add(?User $user, Product $product, ?ProductVariant $variant, int $quantity): CartItem
    {
        $this->assertPurchasable($product, $variant);

        return DB::transaction(function () use ($user, $product, $variant, $quantity): CartItem {
            $cart = $this->resolve($user);

            $item = $cart->items()
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->lockForUpdate()
                ->first();

            if ($item === null && $cart->items()->count() >= (int) config('shop.cart.max_lines')) {
                throw ValidationException::withMessages(['notice' => 'Giỏ hàng đã đạt số dòng sản phẩm tối đa.']);
            }

            $wanted = ($item?->quantity ?? 0) + $quantity;
            $final = $this->capQuantity($product, $variant, $wanted);

            $unit = $variant ? $variant->effectivePrice($product) : $product->currentPrice();

            if ($item) {
                $item->update(['quantity' => $final, 'unit_price_snapshot' => $unit]);
            } else {
                $item = $cart->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'quantity' => $final,
                    'unit_price_snapshot' => $unit,
                ]);
            }

            return $item;
        });
    }

    /**
     * @throws ValidationException
     */
    public function update(CartItem $item, int $quantity): CartItem
    {
        $product = $item->product;

        if ($product === null) {
            throw ValidationException::withMessages(['notice' => 'Sản phẩm này không còn được bán.']);
        }

        $item->update(['quantity' => $this->capQuantity($product, $item->variant, $quantity)]);

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(Cart $cart): void
    {
        DB::transaction(function () use ($cart): void {
            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);
        });
    }

    /**
     * @throws ValidationException with the reason under `coupon`
     */
    public function applyCoupon(Cart $cart, string $code, ?User $user, int $subtotal): void
    {
        $coupon = $this->coupons->find($code);

        if ($coupon === null) {
            throw ValidationException::withMessages(['coupon' => 'Mã giảm giá không tồn tại.']);
        }

        $this->coupons->assertUsable($coupon, $subtotal, $user);

        $cart->update(['coupon_id' => $coupon->id]);
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
    }

    /** Move the guest cart's lines into the user's cart (quantities add up, capped by stock). */
    public function mergeGuestCart(User $user): void
    {
        $guestId = $this->session->pull(self::SESSION_KEY);
        $guest = $guestId ? Cart::whereKey($guestId)->whereNull('user_id')->first() : null;

        if ($guest === null) {
            return;
        }

        DB::transaction(function () use ($guest, $user): void {
            $target = Cart::firstOrCreate(['user_id' => $user->id]);

            foreach ($guest->items()->with(['product', 'variant'])->get() as $line) {
                if ($line->product === null) {
                    continue;
                }

                $existing = $target->items()->where('product_id', $line->product_id)->where('variant_id', $line->variant_id)->first();
                try {
                    $quantity = $this->capQuantity($line->product, $line->variant, ($existing?->quantity ?? 0) + $line->quantity);
                } catch (ValidationException) {
                    continue; // sold out since it was added: drop the line instead of failing the login
                }

                $existing
                    ? $existing->update(['quantity' => $quantity])
                    : $target->items()->create([
                        'product_id' => $line->product_id,
                        'variant_id' => $line->variant_id,
                        'quantity' => $quantity,
                        'unit_price_snapshot' => $line->unit_price_snapshot,
                    ]);
            }

            if ($guest->coupon_id && $target->coupon_id === null) {
                $target->update(['coupon_id' => $guest->coupon_id]);
            }

            $guest->delete();
        });
    }

    /** @throws ValidationException */
    private function assertPurchasable(Product $product, ?ProductVariant $variant): void
    {
        $visible = $this->catalog->visible()->whereKey($product->id)->exists();

        $ok = $visible && ($product->has_variants
            ? $variant !== null && $variant->product_id === $product->id && $variant->is_active
            : $variant === null);

        if (! $ok) {
            throw ValidationException::withMessages([
                'notice' => $product->has_variants && $variant === null
                    ? 'Vui lòng chọn phiên bản sản phẩm.'
                    : 'Sản phẩm này hiện không thể đặt mua.',
            ]);
        }
    }

    /**
     * Clamp a wanted quantity to the per-line maximum and to available stock.
     * Nothing left at all is an error; asking for more than is left is corrected with a notice.
     *
     * @throws ValidationException
     */
    private function capQuantity(Product $product, ?ProductVariant $variant, int $wanted): int
    {
        $available = Inventory::where('product_id', $product->id)->where('variant_id', $variant?->id)->first()?->available() ?? 0;
        $max = min((int) config('shop.cart.max_quantity_per_line'), $available);

        if ($max < 1) {
            throw ValidationException::withMessages(['notice' => 'Sản phẩm này đã hết hàng.']);
        }

        if ($wanted > $max) {
            $this->session->flash('status', "Chỉ có thể đặt tối đa {$max} sản phẩm cho mục này, số lượng đã được điều chỉnh.");
        }

        return max(1, min($wanted, $max));
    }
}
