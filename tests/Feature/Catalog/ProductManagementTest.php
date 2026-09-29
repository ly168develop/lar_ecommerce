<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductManagementTest extends CatalogTestCase
{
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return [
            'category_id' => $this->category->id,
            'name' => 'Áo thun cotton',
            'sku' => 'AT-001',
            'price' => 250000,
            'status' => 'active',
            'stock' => 12,
            ...$override,
        ];
    }

    public function test_client_is_forbidden_everywhere(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->client)->get('/admin/products')->assertForbidden();
        $this->actingAs($this->client)->post('/admin/products', $this->payload())->assertForbidden();
        $this->actingAs($this->client)->delete("/admin/products/{$product->id}")->assertForbidden();
    }

    public function test_create_product_with_opening_stock_and_audit(): void
    {
        $this->actingAs($this->manager)->post('/admin/products', $this->payload(['brand_id' => Brand::factory()->create()->id, 'is_featured' => '1']))
            ->assertRedirect();

        $product = Product::firstOrFail();
        $this->assertSame('ao-thun-cotton', $product->slug);
        $this->assertTrue($product->is_featured);
        $this->assertSame(12, $product->availableStock());
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'purchase', 'quantity_change' => 12, 'created_by' => $this->manager->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'entity_type' => Product::class, 'entity_id' => $product->id]);
    }

    public function test_create_without_stock_still_creates_an_empty_inventory_row(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['stock' => 0]));

        $this->assertSame(0, Inventory::firstOrFail()->quantity);
    }

    public function test_validation_rules(): void
    {
        Product::factory()->create(['sku' => 'DUP-1']);
        $inactive = Category::factory()->create();
        $inactive->delete();

        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['sku' => 'DUP-1']))->assertSessionHasErrors('sku');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['sku' => 'bad sku!']))->assertSessionHasErrors('sku');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['sale_price' => 250000]))->assertSessionHasErrors('sale_price');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['price' => -1]))->assertSessionHasErrors('price');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['category_id' => $inactive->id]))->assertSessionHasErrors('category_id');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload([
            'sale_starts_at' => '2026-10-10T00:00', 'sale_ends_at' => '2026-10-01T00:00',
        ]))->assertSessionHasErrors('sale_ends_at');
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['status' => 'nope']))->assertSessionHasErrors('status');
        $this->assertSame(1, Product::count());
    }

    public function test_update_keeps_own_sku_and_records_only_changed_fields(): void
    {
        $product = Product::factory()->create(['sku' => 'KEEP-1', 'price' => 100000]);

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", $this->payload([
            'name' => $product->name, 'slug' => $product->slug, 'sku' => 'KEEP-1', 'price' => 120000, 'category_id' => $product->category_id,
            'brand_id' => $product->brand_id, 'short_description' => $product->short_description, 'description' => $product->description,
            'cost_price' => $product->cost_price,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(120000, $product->fresh()->price);
        $log = AuditLog::where('action', 'update')->where('entity_id', $product->id)->latest('id')->firstOrFail();
        $this->assertSame(100000, $log->old_values['price']);
        $this->assertSame(120000, $log->new_values['price']);
        $this->assertArrayNotHasKey('name', $log->new_values);
    }

    public function test_stock_field_is_ignored_on_update(): void
    {
        $product = Product::factory()->create();
        app(InventoryService::class)->receive($product, null, 5);

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}", $this->payload([
            'name' => $product->name, 'sku' => $product->sku, 'stock' => 999,
        ]));

        $this->assertSame(5, $product->fresh()->availableStock());
    }

    public function test_mass_assignment_of_protected_columns_is_ignored(): void
    {
        $this->actingAs($this->admin)->post('/admin/products', $this->payload(['rating_avg' => 5, 'rating_count' => 99, 'has_variants' => 1, 'id' => 777]));

        $product = Product::firstOrFail();
        $this->assertNotSame(777, $product->id);
        $this->assertEquals(0, $product->rating_avg);
        $this->assertSame(0, $product->rating_count);
        $this->assertFalse($product->has_variants);
    }

    public function test_description_is_escaped_on_output(): void
    {
        $product = Product::factory()->create(['description' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin)->get("/admin/products/{$product->id}/edit")
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_index_filters_and_stock_column(): void
    {
        $hit = Product::factory()->create(['name' => 'Giày chạy bộ', 'sku' => 'GIAY-1']);
        Product::factory()->create(['name' => 'Áo khoác', 'sku' => 'AO-1']);
        app(InventoryService::class)->receive($hit, null, 7);

        $this->actingAs($this->admin)->get('/admin/products?q=GIAY')->assertOk()->assertSee('Giày chạy bộ')->assertDontSee('Áo khoác');
        $this->actingAs($this->admin)->get('/admin/products?status=draft')->assertOk()->assertDontSee('Giày chạy bộ');
        $this->actingAs($this->admin)->get('/admin/products?category_id='.$hit->category_id)->assertOk()->assertSee('Giày chạy bộ')->assertDontSee('Áo khoác');
        $this->actingAs($this->admin)->get('/admin/products?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_delete_and_restore(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->manager)->delete("/admin/products/{$product->id}");
        $this->assertSoftDeleted($product);
        $this->actingAs($this->admin)->get('/admin/products?trashed=1')->assertSee($product->name);
        $this->actingAs($this->admin)->get("/admin/products/{$product->id}/edit")->assertNotFound();

        $this->actingAs($this->manager)->post("/admin/products/{$product->id}/restore");
        $this->assertNotSoftDeleted($product);
    }

    public function test_slug_stays_unique_including_deleted_products(): void
    {
        $old = Product::factory()->create(['slug' => 'ao-thun-cotton']);
        $old->delete();

        $this->actingAs($this->admin)->post('/admin/products', $this->payload());

        $this->assertSame('ao-thun-cotton-2', Product::where('sku', 'AT-001')->value('slug'));
    }

    // --- images ---

    public function test_upload_images_first_becomes_primary(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.webp')],
        ])->assertSessionHasNoErrors();

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->path);
    }

    public function test_image_validation_and_limit(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => [UploadedFile::fake()->create('doc.pdf', 5, 'application/pdf')],
        ])->assertSessionHasErrorsIn('images');

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => array_map(fn ($i) => UploadedFile::fake()->image("i{$i}.jpg"), range(1, 8)),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => [UploadedFile::fake()->image('extra.jpg')],
        ])->assertSessionHasErrors('notice');
        $this->assertSame(8, $product->images()->count());
    }

    public function test_set_primary_and_delete_promotes_next_image(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ]);
        [$first, $second] = $product->images()->get()->all();

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$second->id}/primary");
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertFalse($first->fresh()->is_primary);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->id}/images/{$second->id}");
        $this->assertModelMissing($second);
        Storage::disk('public')->assertMissing($second->path);
        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_cannot_touch_another_products_image(): void
    {
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$b->id}/images", ['images' => [UploadedFile::fake()->image('x.jpg')]]);
        $image = $b->images()->firstOrFail();

        $this->actingAs($this->admin)->delete("/admin/products/{$a->id}/images/{$image->id}")->assertNotFound();
        $this->assertModelExists($image);
    }

    // --- variants ---

    /** @return array<string, mixed> */
    private function variant(array $override = []): array
    {
        return ['variant' => [
            'name' => 'M - Đỏ', 'sku' => 'AT-001-M', 'options_text' => 'Size: M; Màu: Đỏ', 'stock' => 6, 'is_active' => 1,
            ...$override,
        ]];
    }

    public function test_add_variant_creates_options_inventory_and_flags_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant())->assertSessionHasNoErrors();

        $variant = $product->variants()->firstOrFail();
        $this->assertEquals(['Size' => 'M', 'Màu' => 'Đỏ'], $variant->options);
        $this->assertSame(6, $variant->inventory->quantity);
        $this->assertTrue($product->fresh()->has_variants);
    }

    public function test_variant_validation_uses_its_own_error_bag(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant(['options_text' => 'not valid']))
            ->assertSessionHasErrorsIn('variant', ['variant.options_text']);
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant(['price' => 100, 'sale_price' => 200]))
            ->assertSessionHasErrorsIn('variant', ['variant.sale_price']);
        $this->assertSame(0, $product->variants()->count());
    }

    public function test_variant_sku_must_be_unique(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant());

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant(['name' => 'L']))
            ->assertSessionHasErrorsIn('variant', ['variant.sku']);
    }

    public function test_cannot_add_first_variant_while_product_level_stock_exists(): void
    {
        $product = Product::factory()->create();
        app(InventoryService::class)->receive($product, null, 3);

        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant())->assertSessionHasErrors('notice');
        $this->assertSame(0, $product->variants()->count());
        $this->assertFalse($product->fresh()->has_variants);
    }

    public function test_update_and_delete_variant(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant());
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/products/{$product->id}/variants/{$variant->id}", $this->variant([
            'name' => 'M - Xanh', 'options_text' => 'Size: M; Màu: Xanh', 'price' => 300000, 'is_active' => 0,
        ]))->assertSessionHasNoErrors();
        $variant->refresh();
        $this->assertSame('M - Xanh', $variant->name);
        $this->assertSame(300000, $variant->price);
        $this->assertFalse($variant->is_active);

        $this->actingAs($this->admin)->delete("/admin/products/{$product->id}/variants/{$variant->id}");
        $this->assertSoftDeleted($variant);
        $this->assertFalse($product->fresh()->has_variants);
    }

    public function test_edit_page_renders_variants_and_images_sections(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/variants", $this->variant());

        $this->actingAs($this->admin)->get("/admin/products/{$product->id}/edit")
            ->assertOk()->assertSee('M - Đỏ')->assertSee('Size: M; Màu: Đỏ')->assertSee('Ảnh sản phẩm');
    }
}
