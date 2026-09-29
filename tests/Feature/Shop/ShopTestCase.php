<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\InventoryService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
    }

    protected function customer(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->sync([Role::where('slug', 'client')->value('id')]);

        return $user;
    }

    protected function product(int $price = 100000, int $stock = 10, array $attributes = []): Product
    {
        $product = Product::factory()->create(['price' => $price] + $attributes);
        $stock > 0
            ? app(InventoryService::class)->receive($product, null, $stock)
            : app(InventoryService::class)->ensure($product);

        return $product;
    }

    protected function variantProduct(int $price = 100000, int $stock = 10): array
    {
        $product = Product::factory()->create(['price' => $price, 'has_variants' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $stock > 0
            ? app(InventoryService::class)->receive($product, $variant, $stock)
            : app(InventoryService::class)->ensure($product, $variant);

        return [$product, $variant];
    }

    /** @return array<string, mixed> */
    protected function checkoutPayload(int $expectedTotal, array $override = []): array
    {
        return [
            'customer_name' => 'Nguyễn Văn A',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0901234567',
            'address' => ['recipient_name' => 'Nguyễn Văn A', 'phone' => '0901234567', 'line1' => '1 Lê Lợi', 'city' => 'TP.HCM'],
            'payment_method' => 'cod',
            'expected_total' => $expectedTotal,
            ...$override,
        ];
    }
}
