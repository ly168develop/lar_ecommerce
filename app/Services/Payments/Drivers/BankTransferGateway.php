<?php

declare(strict_types=1);

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentMethod;
use App\Helpers\Money;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;

/** Manual bank transfer: the customer pays into the shop account; staff confirms receipt. */
class BankTransferGateway extends OfflineGateway
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::BankTransfer;
    }

    public function isConfigured(): bool
    {
        return filled(config('payment.bank_transfer.bank_name'))
            && filled(config('payment.bank_transfer.account_number'))
            && filled(config('payment.bank_transfer.account_holder'));
    }

    public function initiate(Payment $payment, string $reference): PaymentResult
    {
        $bank = config('payment.bank_transfer');

        return PaymentResult::instructions(array_filter([
            'Ngân hàng' => $bank['bank_name'],
            'Chi nhánh' => $bank['branch'],
            'Số tài khoản' => $bank['account_number'],
            'Chủ tài khoản' => $bank['account_holder'],
            'Số tiền' => Money::format($payment->amount, $payment->currency),
            'Nội dung chuyển khoản' => $payment->order->code,
        ], fn ($v) => filled($v)));
    }
}
