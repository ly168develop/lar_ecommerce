<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\AddToCartRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use App\Services\Cart\PriceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts, private readonly PriceCalculator $calculator) {}

    public function show(Request $request): View
    {
        $cart = $this->carts->find($request->user());

        return view('client.cart.index', [
            'summary' => $cart ? $this->calculator->summarize($cart, $request->user()) : null,
            'maxPerLine' => (int) config('shop.cart.max_quantity_per_line'),
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $product = Product::findOrFail($request->integer('product_id'));
        $variant = $request->filled('variant_id') ? ProductVariant::find($request->integer('variant_id')) : null;

        $this->carts->add($request->user(), $product, $variant, $request->integer('quantity'));

        return redirect()->route('cart.show')->with('status', "Đã thêm “{$product->name}” vào giỏ hàng.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.cart.max_quantity_per_line')]]);

        $this->carts->update($item, (int) $data['quantity']);

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $this->carts->remove($item);

        return back()->with('status', 'Đã xoá sản phẩm khỏi giỏ hàng.');
    }

    public function clear(Request $request): RedirectResponse
    {
        if ($cart = $this->carts->find($request->user())) {
            $this->carts->clear($cart);
        }

        return back()->with('status', 'Đã xoá toàn bộ giỏ hàng.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['coupon' => ['required', 'string', 'max:50']]);
        $cart = $this->carts->find($request->user());
        abort_if($cart === null, 404);

        $summary = $this->calculator->summarize($cart, $request->user());
        $this->carts->applyCoupon($cart, $data['coupon'], $request->user(), $summary->subtotal);

        return back()->with('status', 'Đã áp dụng mã giảm giá.');
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        if ($cart = $this->carts->find($request->user())) {
            $this->carts->removeCoupon($cart);
        }

        return back()->with('status', 'Đã bỏ mã giảm giá.');
    }

    /** A visitor may only touch lines of their own cart. */
    private function authorizeItem(Request $request, CartItem $item): void
    {
        $cart = $this->carts->find($request->user());

        abort_unless($cart !== null && $item->cart_id === $cart->id, 404);
    }
}
