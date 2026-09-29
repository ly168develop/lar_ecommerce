<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\GatewayException;
use App\Exceptions\Payments\GatewayNotConfiguredException;
use App\Exceptions\Payments\InvalidSignatureException;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\RefundResult;
use App\Services\Payments\WebhookResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stripe Checkout (hosted page). The customer's redirect is never trusted: only the signed
 * `checkout.session.*` webhook changes payment state. VND is a zero-decimal currency.
 */
class StripeGateway implements PaymentGateway
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::Stripe;
    }

    public function isConfigured(): bool
    {
        return filled(config('payment.stripe.secret_key')) && filled(config('payment.stripe.webhook_secret'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function initiate(Payment $payment, string $reference): PaymentResult
    {
        if (! $this->isConfigured()) {
            throw new GatewayNotConfiguredException('Stripe');
        }

        $orderUrl = route('orders.show', $payment->order);

        try {
            $response = Http::withToken((string) config('payment.stripe.secret_key'))
                ->timeout(15)
                ->asForm()
                ->post(rtrim((string) config('payment.stripe.api_base'), '/').'/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'client_reference_id' => $reference,
                    'success_url' => $orderUrl,
                    'cancel_url' => $orderUrl,
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($payment->currency),
                            'unit_amount' => $payment->amount,
                            'product_data' => ['name' => 'Đơn hàng '.$payment->order->code],
                        ],
                    ]],
                    'metadata' => ['payment_id' => (string) $payment->id, 'order_code' => $payment->order->code],
                ]);
        } catch (ConnectionException $e) {
            throw new GatewayException('Không kết nối được Stripe.', 0, $e);
        }

        if ($response->failed() || ! $response->json('url')) {
            throw new GatewayException('Stripe từ chối yêu cầu thanh toán.');
        }

        return PaymentResult::redirect((string) $response->json('url'), (string) $response->json('id'));
    }

    public function handleReturn(Request $request): ?WebhookResult
    {
        return null; // state changes come from the signed webhook only
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $payload = $request->getContent();
        $this->assertSignature($payload, (string) $request->header('Stripe-Signature'));

        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $session = $event['data']['object'] ?? [];

        $status = match (true) {
            $type === 'checkout.session.completed' && ($session['payment_status'] ?? '') === 'paid',
            $type === 'checkout.session.async_payment_succeeded' => PaymentStatus::Paid,
            $type === 'checkout.session.expired',
            $type === 'checkout.session.async_payment_failed' => PaymentStatus::Failed,
            default => PaymentStatus::Pending, // completed-but-unpaid or an event we do not act on
        };

        return new WebhookResult(
            reference: (string) ($session['client_reference_id'] ?? ''),
            status: $status,
            amount: (int) ($session['amount_total'] ?? 0),
            idempotencyKey: 'stripe:'.($event['id'] ?? sha1($payload)),
            providerRef: isset($session['payment_intent']) ? (string) $session['payment_intent'] : ($session['id'] ?? null),
            payload: ['type' => $type, 'session_id' => $session['id'] ?? null, 'payment_status' => $session['payment_status'] ?? null],
        );
    }

    public function acknowledge(): Response
    {
        return response()->json(['received' => true]);
    }

    public function refund(Payment $payment, int $amount): RefundResult
    {
        return RefundResult::manual('Hoàn tiền Stripe thực hiện trên Stripe Dashboard, sau đó ghi nhận trên hệ thống.');
    }

    /** Header format `t=<unix>,v1=<hmac>[,v1=...]`; HMAC-SHA256 over "<t>.<payload>". */
    private function assertSignature(string $payload, string $header): void
    {
        if (! $this->isConfigured() || $header === '') {
            throw new InvalidSignatureException('Stripe signature missing.');
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || $signatures === []) {
            throw new InvalidSignatureException('Stripe signature malformed.');
        }

        if (abs(time() - $timestamp) > (int) config('payment.stripe.webhook_tolerance')) {
            throw new InvalidSignatureException('Stripe signature timestamp outside tolerance.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, (string) config('payment.stripe.webhook_secret'));

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return;
            }
        }

        throw new InvalidSignatureException('Stripe signature mismatch.');
    }
}
