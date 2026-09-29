<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        $size = fake()->randomElement(['S', 'M', 'L', 'XL']);
        $color = fake()->randomElement(['Đen', 'Trắng', 'Xanh', 'Đỏ']);

        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(Str::random(10)),
            'name' => "{$size} - {$color}",
            'options' => ['Size' => $size, 'Màu' => $color],
            'is_active' => true,
        ];
    }
}
