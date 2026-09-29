<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Enums\InventoryTransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(InventoryService::class);
    }

    public function test_ensure_creates_exactly_one_row_per_sellable_unit(): void
    {
        $product = Product::factory()->create();

        $this->service->ensure($product);
        $this->service->ensure($product);

        $this->assertSame(1, Inventory::where('product_id', $product->id)->whereNull('variant_id')->count());
    }

    public function test_receive_increases_stock_and_writes_ledger(): void
    {
        $product = Product::factory()->create();

        $tx = $this->service->receive($product, null, 25, 'PO-1');

        $this->assertSame(InventoryTransactionType::Purchase, $tx->type);
        $this->assertSame(25, $tx->quantity_change);
        $this->assertSame(25, $tx->quantity_after);
        $this->assertSame(25, $product->inventories()->first()->quantity);
    }

    public function test_sell_decreases_stock_and_records_reference(): void
    {
        $product = Product::factory()->create();
        $this->service->receive($product, null, 10);

        $tx = $this->service->sell($product, null, 4, $product);

        $this->assertSame(-4, $tx->quantity_change);
        $this->assertSame(6, $tx->quantity_after);
        $this->assertSame(Product::class, $tx->reference_type);
        $this->assertSame($product->id, $tx->reference_id);
    }

    public function test_cannot_sell_more_than_available_and_stock_is_unchanged(): void
    {
        $product = Product::factory()->create();
        $this->service->receive($product, null, 3);

        try {
            $this->service->sell($product, null, 5);
            $this->fail('Expected InsufficientStockException');
        } catch (InsufficientStockException $e) {
            $this->assertSame(3, $e->available);
            $this->assertSame(5, $e->requested);
        }

        $this->assertSame(3, $product->inventories()->first()->quantity);
        $this->assertSame(1, $product->inventories()->first()->transactions()->count());
    }

    public function test_reserved_stock_is_not_sellable(): void
    {
        $product = Product::factory()->create();
        $this->service->receive($product, null, 10);
        $product->inventories()->first()->update(['reserved' => 8]);

        $this->expectException(InsufficientStockException::class);
        $this->service->sell($product, null, 3);
    }

    public function test_cancel_and_return_restock(): void
    {
        $product = Product::factory()->create();
        $this->service->receive($product, null, 10);
        $this->service->sell($product, null, 4);

        $this->assertSame(InventoryTransactionType::Cancel, $this->service->restockCancelled($product, null, 1)->type);
        $this->assertSame(InventoryTransactionType::Return, $this->service->restockReturned($product, null, 2)->type);
        $this->assertSame(9, $product->inventories()->first()->quantity);
    }

    public function test_adjust_to_sets_absolute_quantity_and_skips_noop(): void
    {
        $product = Product::factory()->create();
        $this->service->receive($product, null, 10);

        $tx = $this->service->adjustTo($product, null, 7, 'Kiểm kê');
        $this->assertSame(-3, $tx->quantity_change);
        $this->assertSame(7, $tx->quantity_after);
        $this->assertSame('Kiểm kê', $tx->note);

        $this->assertNull($this->service->adjustTo($product, null, 7, 'Không đổi'));
        $this->assertSame(2, $product->inventories()->first()->transactions()->count());
    }

    public function test_variants_have_independent_stock(): void
    {
        $product = Product::factory()->create();
        $s = ProductVariant::factory()->create(['product_id' => $product->id]);
        $m = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->service->receive($product, $s, 5);
        $this->service->receive($product, $m, 9);

        $this->assertSame(5, Inventory::where('variant_id', $s->id)->value('quantity'));
        $this->assertSame(9, Inventory::where('variant_id', $m->id)->value('quantity'));
        $this->assertSame(14, $product->availableStock());
    }

    public function test_non_positive_quantities_are_rejected(): void
    {
        $product = Product::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->service->receive($product, null, 0);
    }

    public function test_negative_adjustment_target_is_rejected(): void
    {
        $product = Product::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->service->adjustTo($product, null, -1, 'x');
    }
}
