<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private function stocked(array $attributes = [], int $qty = 10): Product
    {
        $product = Product::factory()->create($attributes);
        $qty > 0
            ? app(InventoryService::class)->receive($product, null, $qty)
            : app(InventoryService::class)->ensure($product);

        return $product;
    }

    // --- home ---

    public function test_home_shows_featured_latest_and_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Giày dép']);
        $this->stocked(['name' => 'Giày nổi bật', 'is_featured' => true, 'category_id' => $category->id]);
        $this->stocked(['name' => 'Sản phẩm mới', 'category_id' => $category->id]);

        $this->get('/')->assertOk()->assertSee('Giày nổi bật')->assertSee('Sản phẩm mới')->assertSee('Giày dép')
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false);
    }

    public function test_home_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSee('Cửa hàng đang cập nhật sản phẩm');
    }

    // --- visibility ---

    public function test_only_active_products_in_active_categories_are_visible(): void
    {
        $this->stocked(['name' => 'Hiển thị']);
        $this->stocked(['name' => 'Bản nháp', 'status' => 'draft']);
        $this->stocked(['name' => 'Đã lưu trữ', 'status' => 'archived']);
        $this->stocked(['name' => 'Danh mục ẩn', 'category_id' => Category::factory()->create(['status' => 'inactive'])->id]);
        $deleted = $this->stocked(['name' => 'Đã xoá']);
        $deleted->delete();
        $trashedCat = Category::factory()->create();
        $this->stocked(['name' => 'Danh mục đã xoá', 'category_id' => $trashedCat->id]);
        $trashedCat->delete();

        $response = $this->get('/products')->assertOk()->assertSee('Hiển thị');
        foreach (['Bản nháp', 'Đã lưu trữ', 'Danh mục ẩn', 'Đã xoá', 'Danh mục đã xoá'] as $hidden) {
            $response->assertDontSee($hidden);
        }
    }

    public function test_hidden_product_detail_pages_are_404(): void
    {
        $this->get('/products/'.$this->stocked(['status' => 'draft'])->slug)->assertNotFound();
        $this->get('/products/'.$this->stocked(['status' => 'archived'])->slug)->assertNotFound();
        $this->get('/products/'.$this->stocked(['category_id' => Category::factory()->create(['status' => 'inactive'])->id])->slug)->assertNotFound();
        $this->get('/products/does-not-exist')->assertNotFound();
    }

    // --- listing: search, filters, sort ---

    public function test_pagination(): void
    {
        Product::factory()->count(14)->create();

        $this->get('/products')->assertOk()->assertSee('14 sản phẩm');
        $this->get('/products?page=2')->assertOk()->assertSee('<link rel="canonical" href="'.route('products.index').'?page=2">', false);
    }

    public function test_search_matches_name_sku_and_short_description_accent_insensitively(): void
    {
        $this->stocked(['name' => 'Áo thun cotton', 'sku' => 'AT-1', 'short_description' => 'Mềm mại']);
        $this->stocked(['name' => 'Quần jean', 'sku' => 'QJ-9', 'short_description' => 'Bền chắc']);

        $this->get('/products?q=ao thun')->assertSee('Áo thun cotton')->assertDontSee('Quần jean');
        $this->get('/products?q=QJ-9')->assertSee('Quần jean')->assertDontSee('Áo thun cotton');
        $this->get('/products?q=bền')->assertSee('Quần jean');
        $this->get('/products?q=thun jean')->assertSee('Không tìm thấy sản phẩm phù hợp');
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $this->stocked(['name' => 'Áo thun']);

        $this->get('/products?q=%25')->assertOk()->assertSee('Không tìm thấy sản phẩm phù hợp');
        $this->get('/products?q=_')->assertOk()->assertSee('Không tìm thấy sản phẩm phù hợp');
    }

    public function test_search_input_is_escaped_in_output(): void
    {
        $this->get('/products?q='.urlencode('<script>alert(1)</script>'))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_brand_price_and_stock_filters(): void
    {
        $brand = Brand::factory()->create();
        $this->stocked(['name' => 'Rẻ nội bộ', 'price' => 100000, 'brand_id' => $brand->id]);
        $this->stocked(['name' => 'Đắt nội bộ', 'price' => 900000, 'brand_id' => $brand->id]);
        $this->stocked(['name' => 'Hàng hết', 'price' => 100000, 'brand_id' => $brand->id], 0);
        $this->stocked(['name' => 'Khác hãng', 'price' => 100000]);

        $this->get("/products?brand_id={$brand->id}")->assertSee('Rẻ nội bộ')->assertSee('Đắt nội bộ')->assertDontSee('Khác hãng');
        $this->get('/products?min_price=500000')->assertSee('Đắt nội bộ')->assertDontSee('Rẻ nội bộ');
        $this->get('/products?max_price=200000')->assertSee('Rẻ nội bộ')->assertDontSee('Đắt nội bộ');
        $this->get('/products?in_stock=1')->assertSee('Rẻ nội bộ')->assertDontSee('Hàng hết');
        $this->get('/products')->assertSee('Hàng hết');
    }

    public function test_price_filter_and_sort_use_the_effective_sale_price(): void
    {
        $this->stocked(['name' => 'Đang sale', 'price' => 1000000, 'sale_price' => 300000]);
        $this->stocked(['name' => 'Sale hết hạn', 'price' => 1000000, 'sale_price' => 300000, 'sale_ends_at' => now()->subDay()]);
        $this->stocked(['name' => 'Sale chưa tới', 'price' => 1000000, 'sale_price' => 300000, 'sale_starts_at' => now()->addDay()]);

        $this->get('/products?max_price=400000')->assertSee('Đang sale')->assertDontSee('Sale hết hạn')->assertDontSee('Sale chưa tới');
        $this->get('/products?sort=price_asc')->assertSeeInOrder(['Đang sale', 'Sale hết hạn']);
    }

    public function test_sorting(): void
    {
        $this->stocked(['name' => 'Bbb', 'price' => 200000]);
        $this->stocked(['name' => 'Aaa', 'price' => 300000]);
        $this->stocked(['name' => 'Ccc', 'price' => 100000]);

        $this->get('/products?sort=price_asc')->assertSeeInOrder(['Ccc', 'Bbb', 'Aaa']);
        $this->get('/products?sort=price_desc')->assertSeeInOrder(['Aaa', 'Bbb', 'Ccc']);
        $this->get('/products?sort=name')->assertSeeInOrder(['Aaa', 'Bbb', 'Ccc']);
        $this->get('/products?sort=newest')->assertSeeInOrder(['Ccc', 'Aaa', 'Bbb']);
    }

    public function test_invalid_query_parameters_are_rejected(): void
    {
        $this->get('/products?sort=drop-table')->assertSessionHasErrors('sort');
        $this->get('/products?min_price=abc')->assertSessionHasErrors('min_price');
        $this->get('/products?page=0')->assertSessionHasErrors('page');
    }

    public function test_filtered_or_sorted_listing_is_noindex_with_clean_canonical(): void
    {
        $this->get('/products')->assertDontSee('noindex', false);

        $response = $this->get('/products?sort=price_asc&q=ao')->assertSee('noindex,follow', false);
        $response->assertSee('<link rel="canonical" href="'.route('products.index').'">', false);
    }

    // --- categories ---

    public function test_category_page_includes_descendant_products(): void
    {
        $root = Category::factory()->create(['name' => 'Thời trang']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Áo']);
        $other = Category::factory()->create();
        $this->stocked(['name' => 'Sản phẩm của con', 'category_id' => $child->id]);
        $this->stocked(['name' => 'Sản phẩm nơi khác', 'category_id' => $other->id]);

        $this->get("/categories/{$root->slug}")->assertOk()->assertSee('Sản phẩm của con')->assertDontSee('Sản phẩm nơi khác')
            ->assertSee('Áo');
        $this->get("/categories/{$child->slug}")->assertOk()->assertSeeInOrder(['Thời trang', 'Áo']);
    }

    public function test_inactive_or_deleted_category_pages_are_404(): void
    {
        $inactive = Category::factory()->create(['status' => 'inactive']);
        $deleted = Category::factory()->create();
        $deleted->delete();

        $this->get("/categories/{$inactive->slug}")->assertNotFound();
        $this->get("/categories/{$deleted->slug}")->assertNotFound();
        $this->get('/categories/nope')->assertNotFound();
    }

    public function test_category_index_lists_active_tree(): void
    {
        $root = Category::factory()->create(['name' => 'Gốc hiển thị']);
        Category::factory()->childOf($root)->create(['name' => 'Con hiển thị']);
        Category::factory()->create(['name' => 'Gốc bị ẩn', 'status' => 'inactive']);

        $this->get('/categories')->assertOk()->assertSee('Gốc hiển thị')->assertSee('Con hiển thị')->assertDontSee('Gốc bị ẩn');
    }

    public function test_navigation_lists_active_categories_only(): void
    {
        Category::factory()->create(['name' => 'Menu hiện']);
        Category::factory()->create(['name' => 'Menu ẩn', 'status' => 'inactive']);

        $this->get('/')->assertSee('Menu hiện')->assertDontSee('Menu ẩn');
    }

    // --- product detail ---

    public function test_product_detail_shows_price_stock_seo_and_json_ld(): void
    {
        $product = $this->stocked([
            'name' => 'Ghế công thái học', 'price' => 2000000, 'sale_price' => 1500000, 'sku' => 'GHE-1',
            'description' => "Dòng 1\nDòng 2", 'seo_title' => 'Ghế tốt nhất', 'seo_description' => 'Mô tả SEO riêng',
        ]);

        $response = $this->get("/products/{$product->slug}")->assertOk()
            ->assertSee('Ghế công thái học')->assertSee('1.500.000 ₫')->assertSee('2.000.000 ₫')->assertSee('-25%')
            ->assertSee('Còn hàng')->assertSee('GHE-1')->assertSee('Dòng 1<br />', false)
            ->assertSee('<title>Ghế tốt nhất · '.config('app.name').'</title>', false)
            ->assertSee('<meta name="description" content="Mô tả SEO riêng">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('property="og:type" content="product"', false);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $m);
        $blocks = collect($m[1])->map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))->keyBy('@type');
        $schema = $blocks['Product'];
        $this->assertSame('Ghế công thái học', $blocks['BreadcrumbList']['itemListElement'][array_key_last($blocks['BreadcrumbList']['itemListElement'])]['name']);
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame(1500000, $schema['offers']['price']);
        $this->assertSame('VND', $schema['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $schema['offers']['availability']);
    }

    public function test_product_detail_escapes_description_and_names(): void
    {
        $product = $this->stocked(['name' => 'X <b>bold</b>', 'description' => '<img src=x onerror=alert(1)>']);

        $this->get("/products/{$product->slug}")->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)->assertDontSee('<b>bold</b>', false);
    }

    public function test_low_and_zero_stock_messages(): void
    {
        $this->get('/products/'.$this->stocked([], 3)->slug)->assertSee('Chỉ còn 3 sản phẩm');
        $out = $this->stocked([], 0);
        $this->get("/products/{$out->slug}")->assertSee('Hết hàng')
            ->assertSee('https://schema.org/OutOfStock', false);
    }

    public function test_variants_are_selectable_with_own_price_and_stock(): void
    {
        $product = Product::factory()->create(['price' => 100000, 'has_variants' => true]);
        $s = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'Size S', 'sku' => 'V-S']);
        $m = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'Size M', 'sku' => 'V-M', 'price' => 150000, 'sale_price' => 120000]);
        $hidden = ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'Size Ẩn', 'is_active' => false]);
        $inventory = app(InventoryService::class);
        $inventory->receive($product, $s, 0 + 1);
        $inventory->receive($product, $m, 8);
        $inventory->receive($product, $hidden, 8);
        $inventory->sell($product, $s, 1);

        $this->get("/products/{$product->slug}")->assertOk()
            ->assertSee('Size S')->assertSee('Size M')->assertDontSee('Size Ẩn')
            ->assertSee('id="variant-'.$s->id.'"', false)
            ->assertSee('120.000 ₫')->assertSee('150.000 ₫')
            ->assertSeeInOrder(['id="variant-'.$s->id.'"', 'disabled']);
    }

    public function test_related_products_share_the_category(): void
    {
        $category = Category::factory()->create();
        $product = $this->stocked(['category_id' => $category->id]);
        $this->stocked(['name' => 'Cùng danh mục', 'category_id' => $category->id]);
        $this->stocked(['name' => 'Khác danh mục']);

        $this->get("/products/{$product->slug}")->assertSee('Sản phẩm liên quan')->assertSee('Cùng danh mục')->assertDontSee('Khác danh mục');
    }

    public function test_variant_effective_price_rules(): void
    {
        $product = Product::factory()->make(['price' => 100000, 'sale_price' => 80000]);
        $inherits = new ProductVariant;
        $ownPrice = (new ProductVariant)->forceFill(['price' => 150000]);
        $ownSale = (new ProductVariant)->forceFill(['price' => 150000, 'sale_price' => 90000]);
        $badSale = (new ProductVariant)->forceFill(['price' => 150000, 'sale_price' => 160000]);

        $this->assertSame(80000, $inherits->effectivePrice($product));
        $this->assertSame(100000, $inherits->listPrice($product));
        $this->assertSame(150000, $ownPrice->effectivePrice($product));
        $this->assertSame(90000, $ownSale->effectivePrice($product));
        $this->assertSame(150000, $badSale->effectivePrice($product));
    }
}
