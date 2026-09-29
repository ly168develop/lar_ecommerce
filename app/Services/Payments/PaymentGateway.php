<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Exceptions\Payments\GatewayException;
use App\Exceptions\Payments\InvalidSignatureException;
use App\Models\Payment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

interface PaymentGateway
{
    public function method(): PaymentMethod;

    /** Credentials/settings present, i.e. safe to offer at checkout. */
    public function isConfigured(): bool;

    /** True for gateways that call back (webhook / signed redirect). */
    public function isOnline(): bool;

    /**
     * Start (or restart) a payment attempt identified by $reference.
     *
     * @throws GatewayException
     */
    public function initiate(Payment $payment, string $reference): PaymentResult;

    /**
     * Verify and parse the customer's redirect back from the gateway; null when unsupported.
     *
     * @throws InvalidSignatureException
     */
    public function handleReturn(Request $request): ?WebhookResult;

    /**
     * Verify and parse a server-to-server notification.
     *
     * @throws InvalidSignatureException
     */
    public function handleWebhook(Request $request): WebhookResult;

    /** The HTTP reply this provider expects after a webhook was processed. */
    public function acknowledge(): Response;

    public function refund(Payment $payment, int $amount): RefundResult;
}
