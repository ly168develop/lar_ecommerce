<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;

/** Cash on delivery: nothing to start; staff/courier marks it paid when the goods are handed over. */
class CodGateway extends OfflineGateway
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::Cod;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function initiate(Payment $payment, string $reference): PaymentResult
    {
        return PaymentResult::none();
    }
}
