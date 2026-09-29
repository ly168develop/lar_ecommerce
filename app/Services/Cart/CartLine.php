<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;

/** One cart row resolved against the live catalog (current price, stock, purchasability). */
final class CartLine
{
    public function __construct(
        public readonly CartItem $item,
        public readonly ?Product $product,
        public readonly ?ProductVariant $variant,
        public readonly int $unitPrice,
        public readonly int $listPrice,
        public readonly int $quantity,
        public readonly int $available,
        public readonly bool $purchasable,
    ) {}

    public function lineTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }

    public function insufficientStock(): bool
    {
        return $this->purchasable && $this->quantity > $this->available;
    }

    /** A line that must be fixed before checkout can proceed. */
    public function blocking(): bool
    {
        return ! $this->purchasable || $this->insufficientStock();
    }

    public function priceChanged(): bool
    {
        return $this->purchasable && $this->item->unit_price_snapshot !== $this->unitPrice;
    }

    public function name(): string
    {
        return $this->product?->name ?? 'Sản phẩm không còn bán';
    }

    public function label(): ?string
    {
        return $this->variant?->name;
    }

    public function sku(): ?string
    {
        return $this->variant?->sku ?? $this->product?->sku;
    }

    public function issue(): ?string
    {
        return match (true) {
            ! $this->purchasable => 'Sản phẩm này không còn được bán. Vui lòng xoá khỏi giỏ hàng.',
            $this->available <= 0 => 'Đã hết hàng.',
            $this->insufficientStock() => "Chỉ còn {$this->available} sản phẩm trong kho.",
            default => null,
        };
    }
}
