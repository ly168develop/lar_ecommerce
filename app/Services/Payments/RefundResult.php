<?php

declare(strict_types=1);

namespace App\Services\Payments;

final class RefundResult
{
    private function __construct(public readonly bool $automatic, public readonly string $message) {}

    /** Money is returned outside the system (cash / bank); staff records it. */
    public static function manual(string $message): self
    {
        return new self(false, $message);
    }

    public static function refunded(string $message = 'Đã hoàn tiền qua cổng thanh toán.'): self
    {
        return new self(true, $message);
    }
}
