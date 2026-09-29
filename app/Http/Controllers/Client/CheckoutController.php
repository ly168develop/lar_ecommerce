<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Actions\Client\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Exceptions\Payments\GatewayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CheckoutRequest;
use App\Services\Cart\CartService;
use App\Services\Cart\PriceCalculator;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $carts, PriceCalculator $calculator, PaymentManager $payments): View|RedirectResponse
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
            'methods' => $payments->available(),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder, PaymentService $payments): RedirectResponse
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

        // The order exists and stock is held; now start the payment with the chosen gateway.
        try {
            $result = $payments->initiate($order->payments()->firstOrFail());
        } catch (GatewayException) {
            return redirect()->route('orders.show', $order)->withErrors([
                'notice' => 'Đơn hàng đã được tạo nhưng chưa thể chuyển tới cổng thanh toán. Bạn có thể thanh toán lại từ trang đơn hàng.',
            ]);
        }

        return $result->redirectUrl
            ? redirect()->away($result->redirectUrl)
            : redirect()->route('orders.show', $order)->with('status', 'Đặt hàng thành công! Cảm ơn bạn.');
    }
}
