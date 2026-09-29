<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Product;
use App\Support\VariantOptions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    private function product(array $attributes): Product
    {
        return (new Product)->forceFill($attributes);
    }

    public function test_regular_price_when_no_sale(): void
    {
        $product = $this->product(['price' => 100000]);

        $this->assertFalse($product->isOnSale());
        $this->assertSame(100000, $product->currentPrice());
    }

    public function test_sale_price_applies_without_window(): void
    {
        $product = $this->product(['price' => 100000, 'sale_price' => 80000]);

        $this->assertTrue($product->isOnSale());
        $this->assertSame(80000, $product->currentPrice());
    }

    public function test_sale_price_respects_window(): void
    {
        $product = $this->product([
            'price' => 100000, 'sale_price' => 80000,
            'sale_starts_at' => Carbon::parse('2026-10-01'), 'sale_ends_at' => Carbon::parse('2026-10-10'),
        ]);

        $this->assertSame(100000, $product->currentPrice(Carbon::parse('2026-09-30')));
        $this->assertSame(80000, $product->currentPrice(Carbon::parse('2026-10-05')));
        $this->assertSame(100000, $product->currentPrice(Carbon::parse('2026-10-11')));
    }

    public function test_sale_price_not_lower_than_price_is_ignored(): void
    {
        $this->assertSame(100000, $this->product(['price' => 100000, 'sale_price' => 100000])->currentPrice());
        $this->assertSame(100000, $this->product(['price' => 100000, 'sale_price' => 120000])->currentPrice());
    }

    public function test_variant_options_parse_and_format(): void
    {
        $this->assertSame(['Size' => 'M', 'Màu' => 'Đỏ'], VariantOptions::parse('Size: M; Màu: Đỏ'));
        $this->assertSame(['Size' => 'M', 'Màu' => 'Đỏ'], VariantOptions::parse("Size: M\nMàu: Đỏ"));
        $this->assertSame('Size: M; Màu: Đỏ', VariantOptions::format(['Size' => 'M', 'Màu' => 'Đỏ']));
        $this->assertSame([], VariantOptions::parse(''));
    }

    public function test_variant_options_reject_malformed_text(): void
    {
        $this->assertNull(VariantOptions::parse('just text'));
        $this->assertNull(VariantOptions::parse('Size:'));
        $this->assertNull(VariantOptions::parse(': M'));
    }
}
