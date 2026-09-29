<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Exceptions\Payments\InvalidSignatureException;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\RefundResult;
use App\Services\Payments\WebhookResult;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shared behaviour of methods settled by hand (COD, bank transfer): no callbacks, manual refunds. */
abstract class OfflineGateway implements PaymentGateway
{
    public function isOnline(): bool
    {
        return false;
    }

    public function handleReturn(Request $request): ?WebhookResult
    {
        return null;
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        throw new InvalidSignatureException('This payment method has no webhook.');
    }

    public function acknowledge(): Response
    {
        return response()->noContent();
    }

    public function refund(Payment $payment, int $amount): RefundResult
    {
        return RefundResult::manual('Hoàn tiền thủ công cho khách (tiền mặt hoặc chuyển khoản), sau đó ghi nhận trên hệ thống.');
    }
}
