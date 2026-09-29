<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Chưa thanh toán',
            self::Pending => 'Chờ thanh toán',
            self::Paid => 'Đã thanh toán',
            self::Failed => 'Thất bại',
            self::PartiallyRefunded => 'Hoàn tiền một phần',
            self::Refunded => 'Đã hoàn tiền',
        };
    }

    /** Bootstrap contextual colour. */
    public function color(): string
    {
        return match ($this) {
            self::Unpaid, self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::PartiallyRefunded, self::Refunded => 'secondary',
        };
    }
}
