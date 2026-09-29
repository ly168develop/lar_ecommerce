<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Development catalog (categories tree, brands, products with stock and a few variants).
 * Safe to run repeatedly: existing slugs/SKUs are skipped.
 */
class CatalogSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const CATEGORIES = [
        'Thời trang' => ['Áo thun', 'Quần jean', 'Giày dép'],
        'Điện tử' => ['Điện thoại', 'Phụ kiện'],
        'Nhà cửa' => ['Đồ bếp', 'Trang trí'],
    ];

    private const BRANDS = ['Aurora', 'Nordic', 'Kaze', 'Lumen', 'Terra'];

    public function run(InventoryService $inventory): void
    {
        $brands = collect(self::BRANDS)->map(fn (string $name) => Brand::firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name],
        ));

        $leaves = collect();
        foreach (self::CATEGORIES as $parentName => $children) {
            $parent = Category::firstOrCreate(['slug' => Str::slug($parentName)], ['name' => $parentName]);
            foreach ($children as $i => $childName) {
                $leaves->push(Category::firstOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'parent_id' => $parent->id, 'sort_order' => $i],
                ));
            }
        }

        foreach ($leaves as $index => $category) {
            for ($n = 1; $n <= 4; $n++) {
                $sku = sprintf('DEV-%02d-%02d', $index + 1, $n);
                if (Product::withTrashed()->where('sku', $sku)->exists()) {
                    continue;
                }

                $factory = Product::factory()
                    ->state(['category_id' => $category->id, 'brand_id' => $brands->random()->id, 'sku' => $sku]);
                $product = ($n === 1 ? $factory->featured() : $factory)
                    ->when($n === 2, fn ($f) => $f->onSale())
                    ->when($n === 4, fn ($f) => $f->draft())
                    ->create();

                if ($category->name === 'Áo thun' && $n === 1) {
                    $this->variants($product, $inventory);
                } else {
                    $inventory->receive($product, null, fake()->numberBetween($n === 3 ? 1 : 10, 80), 'Tồn kho ban đầu');
                }
            }
        }
    }

    private function variants(Product $product, InventoryService $inventory): void
    {
        foreach (['S', 'M', 'L'] as $size) {
            $variant = $product->variants()->create([
                'sku' => "{$product->sku}-{$size}",
                'name' => "Size {$size}",
                'options' => ['Size' => $size],
            ]);
            $inventory->receive($product, $variant, fake()->numberBetween(5, 40), 'Tồn kho ban đầu');
        }

        $product->update(['has_variants' => true, 'status' => ProductStatus::Active]);
    }
}
