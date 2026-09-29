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
}
