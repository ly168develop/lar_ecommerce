<?php

declare(strict_types=1);

namespace App\Services\Reports;

/** One row of the revenue-by-category report. */
final class CategoryRevenue
{
    public function __construct(
        public readonly string $name,
        public readonly int $orders,
        public readonly int $units,
        public readonly int $revenue,
    ) {}
}
