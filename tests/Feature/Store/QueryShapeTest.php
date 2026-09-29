<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Models\Category;
use App\Models\Product;
use App\Repositories\CatalogRepository;
use App\Services\InventoryService;
use App\Services\Reports\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Guards the query shapes that were rewritten after measuring them on a 20k-product / 60k-order dataset. */
class QueryShapeTest extends TestCase
{
    use RefreshDatabase;

    public function test_primary_image_is_the_flagged_one_then_lowest_sort_order(): void
    {
        $product = Product::factory()->create();
        $product->images()->createMany([
            ['path' => 'c.jpg', 'is_primary' => false, 'sort_order' => 3],
            ['path' => 'b.jpg', 'is_primary' => false, 'sort_order' => 1],
            ['path' => 'a.jpg', 'is_primary' => true, 'sort_order' => 9],
        ]);
        $plain = Product::factory()->create();
        $plain->images()->createMany([['path' => 'y.jpg', 'is_primary' => false, 'sort_order' => 2], ['path' => 'x.jpg', 'is_primary' => false, 'sort_order' => 1]]);

        $loaded = Product::with('primaryImage')->whereKey([$product->id, $plain->id])->get()->keyBy('id');

        $this->assertSame('a.jpg', $loaded[$product->id]->primaryImage->path);
        $this->assertSame('x.jpg', $loaded[$plain->id]->primaryImage->path);
        $this->assertNull(Product::factory()->create()->load('primaryImage')->primaryImage);
    }

    public function test_image_eager_loading_is_restricted_to_the_requested_products(): void
    {
        $products = Product::factory()->count(3)->create();
        DB::enableQueryLog();

        Product::with('primaryImage')->whereKey($products->pluck('id'))->get();

        $imageSql = collect(DB::getQueryLog())->pluck('query')->first(fn ($q) => str_contains($q, 'product_images'));
        $this->assertStringContainsString('`product_id` in', $imageSql);
        $this->assertStringNotContainsString('inner join (select min', $imageSql, 'ofMany subqueries scan the whole table');
    }

    public function test_visibility_uses_an_in_list_and_reacts_to_category_changes(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $repo = app(CatalogRepository::class);

        $this->assertStringNotContainsString('exists (select', strtolower($repo->visible()->toSql()));
        $this->assertTrue($repo->visible()->whereKey($product->id)->exists());

        $category->update(['status' => 'inactive']);
        $this->assertFalse($repo->visible()->whereKey($product->id)->exists(), 'the cached category list is refreshed on change');

        $category->update(['status' => 'active']);
        $category->delete();
        $this->assertFalse($repo->visible()->whereKey($product->id)->exists());
    }

    public function test_inventory_report_totals_cover_all_rows_but_only_the_limit_is_listed(): void
    {
        $stock = app(InventoryService::class);
        foreach ([0, 2, 30, 40, 50] as $qty) {
            $product = Product::factory()->create(['cost_price' => 100, 'price' => 300]);
            $qty > 0 ? $stock->receive($product, null, $qty) : $stock->ensure($product);
        }

        $report = app(ReportService::class)->inventory(limit: 2);

        $this->assertCount(2, $report['rows']);
        $this->assertSame(5, $report['total_rows']);
        $this->assertSame([122, 12200, 36600, 1, 1], [$report['totals']['units'], $report['totals']['cost_value'], $report['totals']['retail_value'], $report['totals']['low'], $report['totals']['out']]);
        $this->assertSame([0, 2], $report['rows']->pluck('available')->all(), 'lowest stock first');
    }

    public function test_inventory_export_streams_every_row(): void
    {
        $stock = app(InventoryService::class);
        Product::factory()->count(3)->create()->each(fn ($p) => $stock->receive($p, null, 5));

        $this->assertCount(3, app(ReportService::class)->inventoryExport()->all());
    }
}
