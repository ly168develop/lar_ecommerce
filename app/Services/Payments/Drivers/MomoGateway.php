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

/** MoMo captureWallet (v2): create a payment request, confirm via the signed IPN / redirect. HMAC-SHA256. */
class MomoGateway implements PaymentGateway
{
    /** Fields covered by the signature of an IPN / redirect, in the order MoMo defines. */
    private const CALLBACK_FIELDS = [
        'accessKey', 'amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType',
        'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId',
    ];

    public function method(): PaymentMethod
    {
        return PaymentMethod::Momo;
    }

    public function isConfigured(): bool
    {
        return filled(config('payment.momo.partner_code'))
            && filled(config('payment.momo.access_key'))
            && filled(config('payment.momo.secret_key'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function initiate(Payment $payment, string $reference): PaymentResult
    {
        if (! $this->isConfigured()) {
            throw new GatewayNotConfiguredException('MoMo');
        }

        $body = [
            'partnerCode' => config('payment.momo.partner_code'),
            'accessKey' => config('payment.momo.access_key'),
            'requestId' => $reference,
            'amount' => $payment->amount,
            'orderId' => $reference,
            'orderInfo' => 'Thanh toan don hang '.$payment->order->code,
            'redirectUrl' => route('payments.return', 'momo'),
            'ipnUrl' => route('webhooks.payments', 'momo'),
            'requestType' => 'captureWallet',
            'extraData' => '',
            'lang' => 'vi',
        ];
        ksort($body);
        $body['signature'] = $this->signature($body);

        try {
            $response = Http::timeout(15)->acceptJson()->asJson()->post(config('payment.momo.endpoint'), $body);
        } catch (ConnectionException $e) {
            throw new GatewayException('Không kết nối được MoMo.', 0, $e);
        }

        if ($response->failed() || (int) $response->json('resultCode') !== 0 || ! $response->json('payUrl')) {
            throw new GatewayException('MoMo từ chối yêu cầu thanh toán.');
        }

        return PaymentResult::redirect((string) $response->json('payUrl'), $reference);
    }

    public function handleReturn(Request $request): ?WebhookResult
    {
        return $this->parse($request->query());
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return $this->parse($request->json()->all() ?: $request->all());
    }

    public function acknowledge(): Response
    {
        return response()->noContent();
    }

    public function refund(Payment $payment, int $amount): RefundResult
    {
        return RefundResult::manual('Hoàn tiền MoMo thực hiện trên cổng quản trị MoMo, sau đó ghi nhận trên hệ thống.');
    }

    /** @param  array<string, mixed>  $data */
    private function parse(array $data): WebhookResult
    {
        $received = (string) ($data['signature'] ?? '');
        // The access key is ours: never take it from the request.
        $data['accessKey'] = config('payment.momo.access_key');

        if (! $this->isConfigured() || $received === '' || ! hash_equals($this->signature($data), $received)) {
            throw new InvalidSignatureException('MoMo signature mismatch.');
        }

        $paid = (int) ($data['resultCode'] ?? -1) === 0;
        unset($data['accessKey'], $data['signature']);

        return new WebhookResult(
            reference: (string) ($data['orderId'] ?? ''),
            status: $paid ? PaymentStatus::Paid : PaymentStatus::Failed,
            amount: (int) ($data['amount'] ?? 0),
            idempotencyKey: 'momo:'.($data['orderId'] ?? '').':'.($data['transId'] ?? 'none').':'.($data['resultCode'] ?? ''),
            providerRef: isset($data['transId']) ? (string) $data['transId'] : null,
            payload: $data,
        );
    }

    /** @param  array<string, mixed>  $data */
    private function signature(array $data): string
    {
        $fields = isset($data['requestType'])
            ? ['accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo', 'partnerCode', 'redirectUrl', 'requestId', 'requestType']
            : self::CALLBACK_FIELDS;

        $raw = collect($fields)->map(fn ($f) => $f.'='.($data[$f] ?? ''))->implode('&');

        return hash_hmac('sha256', $raw, (string) config('payment.momo.secret_key'));
    }
}
