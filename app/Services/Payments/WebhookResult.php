<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

/** A verified notification from a gateway (webhook/IPN or signed browser return). */
final class WebhookResult
{
    /**
     * @param  string  $reference  Our reference sent at initiation (payment_transactions.provider_ref)
     * @param  PaymentStatus  $status  Paid, Failed or Pending
     * @param  int  $amount  Amount the gateway says was paid, in VND
     * @param  string  $idempotencyKey  Unique per provider event; duplicates are ignored
     * @param  array<string, mixed>  $payload  Sanitised copy kept for audit
     */
    public function __construct(
        public readonly string $reference,
        public readonly PaymentStatus $status,
        public readonly int $amount,
        public readonly string $idempotencyKey,
        public readonly ?string $providerRef = null,
        public readonly array $payload = [],
    ) {}
}
