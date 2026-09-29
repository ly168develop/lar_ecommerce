<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_planned_tables_exist(): void
    {
        $tables = [
            'users', 'roles', 'permissions', 'role_user', 'permission_role', 'categories', 'brands', 'products',
            'product_images', 'product_variants', 'inventories', 'inventory_transactions', 'carts', 'cart_items',
            'addresses', 'orders', 'order_items', 'order_status_histories', 'payments', 'payment_transactions',
            'coupons', 'coupon_usages', 'reviews', 'wishlists', 'wishlist_items', 'banners', 'notifications',
            'settings', 'audit_logs',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_product_slug_and_sku_are_unique(): void
    {
        $category = Category::create(['name' => 'Áo', 'slug' => 'ao']);
        $attributes = ['category_id' => $category->id, 'name' => 'A', 'slug' => 'a', 'sku' => 'SKU-1', 'price' => 100000];

        Product::create($attributes);

        $this->expectException(QueryException::class);
        Product::create($attributes);
    }

    public function test_product_relations_and_inventory_availability(): void
    {
        $category = Category::create(['name' => 'Áo', 'slug' => 'ao']);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'A', 'slug' => 'a', 'sku' => 'SKU-1', 'price' => 100000,
        ]);
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 10, 'reserved' => 3]);

        $this->assertTrue($product->category->is($category));
        $this->assertSame(7, $inventory->available());
        $this->assertCount(1, $product->inventories);
    }

    public function test_deleting_category_with_products_is_restricted(): void
    {
        $category = Category::create(['name' => 'Áo', 'slug' => 'ao']);
        Product::create([
            'category_id' => $category->id, 'name' => 'A', 'slug' => 'a', 'sku' => 'SKU-1', 'price' => 1,
        ]);

        $this->expectException(QueryException::class);
        $category->forceDelete();
    }
}
