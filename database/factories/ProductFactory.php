<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(3, true));
        $price = fake()->numberBetween(20, 2000) * 1000;

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'sku' => strtoupper(Str::random(8)),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(2, true),
            'price' => $price,
            'cost_price' => (int) ($price * 0.6),
            'status' => ProductStatus::Active,
            'is_featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft]);
    }

    public function onSale(float $discount = 0.2): static
    {
        return $this->state(fn (array $attributes) => ['sale_price' => (int) ($attributes['price'] * (1 - $discount))]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
