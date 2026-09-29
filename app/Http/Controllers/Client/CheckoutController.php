<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Actions\Client\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CheckoutRequest;
use App\Services\Cart\CartService;
use App\Services\Cart\PriceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $carts, PriceCalculator $calculator): View|RedirectResponse
    {
        $cart = $carts->find($request->user());
        $summary = $cart ? $calculator->summarize($cart, $request->user()) : null;

        if ($summary === null || $summary->isEmpty()) {
            return redirect()->route('cart.show')->with('status', 'Giỏ hàng của bạn đang trống.');
        }

        if ($summary->hasBlockingIssues()) {
            return redirect()->route('cart.show')->withErrors(['notice' => 'Một số sản phẩm trong giỏ cần được điều chỉnh trước khi thanh toán.']);
        }

        return view('client.checkout.create', [
            'summary' => $summary,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get(),
            'methods' => array_map(fn (string $m) => PaymentMethod::from($m), config('shop.payment_methods')),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $order = $placeOrder(
            $request->user(),
            $request->shippingAddress(),
            ['name' => $request->validated('customer_name'), 'email' => $request->validated('customer_email'), 'phone' => $request->validated('customer_phone')],
            $request->validated('note'),
            PaymentMethod::from($request->validated('payment_method')),
            (int) $request->validated('expected_total'),
            $request->boolean('save_address') && ! $request->filled('address_id'),
        );

        return redirect()->route('orders.show', $order)->with('status', 'Đặt hàng thành công! Cảm ơn bạn.');
    }
}
