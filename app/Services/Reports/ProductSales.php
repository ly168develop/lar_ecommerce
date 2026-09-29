<?php

declare(strict_types=1);

namespace App\Services\Reports;

/** One row of the best-sellers report (name and SKU come from the order snapshot). */
final class ProductSales
{
    public function __construct(
        public readonly string $name,
        public readonly string $sku,
        public readonly int $units,
        public readonly int $revenue,
    ) {}
}
