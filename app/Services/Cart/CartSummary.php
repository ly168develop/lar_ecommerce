<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Coupon;
use App\Services\SettingsService;
use Illuminate\Support\Collection;

final class CartSummary
{
    /**
     * @param  Collection<int, CartLine>  $lines
     */
    public function __construct(
        public readonly Collection $lines,
        public readonly int $subtotal,
        public readonly int $discount,
        public readonly int $shipping,
        public readonly int $tax,
        public readonly int $total,
        public readonly ?Coupon $coupon,
        public readonly ?string $couponError,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines->isEmpty();
    }

    public function itemCount(): int
    {
        return (int) $this->lines->sum('quantity');
    }

    public function hasBlockingIssues(): bool
    {
        return $this->lines->contains(fn (CartLine $line) => $line->blocking());
    }

    public function hasPriceChanges(): bool
    {
        return $this->lines->contains(fn (CartLine $line) => $line->priceChanged());
    }

    public function freeShippingRemaining(): int
    {
        $threshold = app(SettingsService::class)->int('shipping.free_threshold');
        $goods = $this->subtotal - $this->discount;

        return $this->shipping > 0 ? max(0, $threshold - $goods) : 0;
    }
}
