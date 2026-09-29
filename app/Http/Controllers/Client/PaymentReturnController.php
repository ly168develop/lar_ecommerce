<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\InvalidSignatureException;
use App\Exceptions\Payments\UnknownPaymentReferenceException;
use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where a gateway sends the customer's browser back. The result is trusted only if the gateway's
 * signature verifies, and applying it is idempotent (the IPN may already have done so).
 */
class PaymentReturnController extends Controller
{
    public function __invoke(Request $request, string $driver, PaymentManager $manager, PaymentService $payments): RedirectResponse
    {
        $method = PaymentMethod::tryFrom($driver);
        $gateway = $method ? $manager->gateway($method) : null;

        abort_unless($gateway !== null && $gateway->isOnline(), 404);

        try {
            $result = $gateway->handleReturn($request);
            $payment = $result ? $payments->apply($result) : null;
        } catch (InvalidSignatureException|UnknownPaymentReferenceException) {
            return redirect()->route('orders.index')->withErrors(['notice' => 'Không thể xác thực kết quả thanh toán. Nếu tiền đã bị trừ, vui lòng liên hệ cửa hàng.']);
        }

        if ($payment === null) {
            return redirect()->route('orders.index');
        }

        $redirect = redirect()->route('orders.show', $payment->order);

        return $payment->status === PaymentStatus::Paid
            ? $redirect->with('status', 'Thanh toán thành công. Cảm ơn bạn!')
            : $redirect->withErrors(['notice' => 'Thanh toán chưa thành công. Bạn có thể thử lại từ trang đơn hàng.']);
    }
}
