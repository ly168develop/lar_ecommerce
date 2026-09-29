<?php

declare(strict_types=1);

namespace App\Helpers;

/** Money is stored as integer minor units (VND has no fraction). */
final class Money
{
    public static function format(int $amount, string $currency = 'VND'): string
    {
        return match ($currency) {
            'VND' => number_format($amount, 0, ',', '.').' ₫',
            default => number_format($amount / 100, 2, '.', ',').' '.$currency,
        };
    }
}
