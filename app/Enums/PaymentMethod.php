<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case BankTransfer = 'bank_transfer';
    case Vnpay = 'vnpay';
    case Momo = 'momo';
    case Stripe = 'stripe';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Thanh toán khi nhận hàng (COD)',
            self::BankTransfer => 'Chuyển khoản ngân hàng',
            self::Vnpay => 'VNPay',
            self::Momo => 'MoMo',
            self::Stripe => 'Thẻ quốc tế (Stripe)',
        };
    }
}
