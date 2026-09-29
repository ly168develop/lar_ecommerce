<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\GatewayException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/** "Pay now / try again" for an unpaid online order. */
class OrderPaymentController extends Controller
{
    public function store(Order $order, PaymentManager $manager, PaymentService $payments): RedirectResponse
    {
        $this->authorize('view', $order);

        $payment = $order->payments()->latest('id')->first();
        $gateway = $payment ? $manager->gateway($payment->method) : null;

        $retryable = $payment !== null
            && $gateway->isOnline()
            && $order->status === OrderStatus::Pending
            && in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Failed], true);

        if (! $retryable) {
            throw ValidationException::withMessages(['notice' => 'Đơn hàng này không thể thanh toán trực tuyến lúc này.']);
        }

        try {
            $result = $payments->initiate($payment);
        } catch (GatewayException) {
            return back()->withErrors(['notice' => 'Chưa thể kết nối cổng thanh toán. Vui lòng thử lại sau ít phút.']);
        }

        return $result->redirectUrl ? redirect()->away($result->redirectUrl) : back();
    }
}
