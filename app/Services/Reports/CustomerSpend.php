<?php

declare(strict_types=1);

namespace App\Services\Reports;

/** One row of the top-customers report. */
final class CustomerSpend
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly int $orders,
        public readonly int $spent,
    ) {}
}
