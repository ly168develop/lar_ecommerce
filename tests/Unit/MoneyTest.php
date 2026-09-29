<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_vnd_without_decimals(): void
    {
        $this->assertSame('1.234.000 ₫', Money::format(1234000));
        $this->assertSame('0 ₫', Money::format(0));
    }

    public function test_formats_other_currencies_from_minor_units(): void
    {
        $this->assertSame('12.34 USD', Money::format(1234, 'USD'));
    }
}
