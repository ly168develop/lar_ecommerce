<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\GatewayNotConfiguredException;
use App\Exceptions\Payments\InvalidSignatureException;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\RefundResult;
use App\Services\Payments\WebhookResult;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * VNPay (API 2.1.0): redirect to the hosted page, confirm through the signed IPN
 * (and the signed browser return as a fallback). HMAC-SHA512 over the sorted, url-encoded query.
 */
class VnpayGateway implements PaymentGateway
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::Vnpay;
    }

    public function isConfigured(): bool
    {
        return filled(config('payment.vnpay.tmn_code')) && filled(config('payment.vnpay.hash_secret'));
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function initiate(Payment $payment, string $reference): PaymentResult
    {
        if (! $this->isConfigured()) {
            throw new GatewayNotConfiguredException('VNPay');
        }

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('payment.vnpay.tmn_code'),
            'vnp_Amount' => $payment->amount * 100,
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => request()->ip() ?? '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang '.$payment->order->code,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => route('payments.return', 'vnpay'),
            'vnp_TxnRef' => $reference,
        ];

        return PaymentResult::redirect(config('payment.vnpay.url').'?'.$this->query($params).'&vnp_SecureHash='.$this->sign($params), $reference);
    }

    public function handleReturn(Request $request): ?WebhookResult
    {
        return $this->parse($request);
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return $this->parse($request);
    }

    public function acknowledge(): Response
    {
        return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    public function refund(Payment $payment, int $amount): RefundResult
    {
        return RefundResult::manual('Hoàn tiền VNPay thực hiện trên cổng quản trị VNPay, sau đó ghi nhận trên hệ thống.');
    }

    private function parse(Request $request): WebhookResult
    {
        $data = collect($request->query())->filter(fn ($v, $k) => str_starts_with((string) $k, 'vnp_'))->all();
        $received = (string) ($data['vnp_SecureHash'] ?? '');
        unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);

        if (! $this->isConfigured() || $received === '' || ! hash_equals($this->sign($data), strtolower($received))) {
            throw new InvalidSignatureException('VNPay signature mismatch.');
        }

        $success = ($data['vnp_ResponseCode'] ?? null) === '00' && ($data['vnp_TransactionStatus'] ?? '00') === '00';

        return new WebhookResult(
            reference: (string) ($data['vnp_TxnRef'] ?? ''),
            status: $success ? PaymentStatus::Paid : PaymentStatus::Failed,
            amount: intdiv((int) ($data['vnp_Amount'] ?? 0), 100),
            idempotencyKey: 'vnpay:'.($data['vnp_TxnRef'] ?? '').':'.($data['vnp_TransactionNo'] ?? 'none').':'.($data['vnp_ResponseCode'] ?? ''),
            providerRef: $data['vnp_TransactionNo'] ?? null,
            payload: $data,
        );
    }

    /** @param  array<string, mixed>  $params */
    private function sign(array $params): string
    {
        return hash_hmac('sha512', $this->query($params), (string) config('payment.vnpay.hash_secret'));
    }

    /** @param  array<string, mixed>  $params */
    private function query(array $params): string
    {
        ksort($params);

        return collect($params)->map(fn ($v, $k) => urlencode((string) $k).'='.urlencode((string) $v))->implode('&');
    }
}
