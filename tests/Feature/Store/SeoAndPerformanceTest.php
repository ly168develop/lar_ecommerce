<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\CatalogCache;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function stocked(array $attributes = []): Product
    {
        $product = Product::factory()->create($attributes);
        app(InventoryService::class)->receive($product, null, 5);

        return $product;
    }

    /** @return list<string> */
    private function sitemapUrls(): array
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());

        return array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));
    }

    // --- robots.txt ---

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
    }

    public function test_robots_in_production_hides_private_areas_and_links_the_sitemap(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $body = $this->get('/robots.txt')->assertOk()->getContent();

        foreach (['/admin', '/cart', '/checkout', '/account', '/orders', '/webhooks', '/payments'] as $path) {
            $this->assertStringContainsString("Disallow: {$path}", $body);
        }
        $this->assertStringNotContainsString("Disallow: /\n", $body, 'production must stay crawlable');
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $body);
    }

    // --- sitemap.xml ---

    public function test_sitemap_lists_visible_content_only(): void
    {
        $category = Category::factory()->create();
        $visible = $this->stocked(['category_id' => $category->id]);
        $draft = $this->stocked(['status' => 'draft']);
        $hiddenCategory = Category::factory()->create(['status' => 'inactive']);
        $inHidden = $this->stocked(['category_id' => $hiddenCategory->id]);
        $deleted = $this->stocked();
        $deleted->delete();

        $urls = $this->sitemapUrls();

        $this->assertContains(route('home'), $urls);
        $this->assertContains(route('categories.show', $category), $urls);
        $this->assertContains(route('products.show', $visible), $urls);
        foreach ([route('products.show', $draft), route('categories.show', $hiddenCategory), route('products.show', $inHidden), route('products.show', $deleted)] as $hidden) {
            $this->assertNotContains($hidden, $urls);
        }
    }

    public function test_sitemap_has_valid_xml_and_lastmod(): void
    {
        $product = $this->stocked();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $response->getContent());
        $xml = simplexml_load_string($response->getContent());
        $entry = collect($xml->url)->first(fn ($u) => (string) $u->loc === route('products.show', $product));
        $this->assertSame($product->updated_at->toAtomString(), (string) $entry->lastmod);
    }

    public function test_sitemap_is_cached_and_refreshed_when_the_catalog_changes(): void
    {
        $first = $this->stocked(['name' => 'Có sẵn']);
        $this->assertContains(route('products.show', $first), $this->sitemapUrls());

        DB::enableQueryLog();
        $this->get('/sitemap.xml')->assertOk();
        $this->assertCount(0, DB::getQueryLog(), 'served from cache without touching the catalog tables');
        DB::disableQueryLog();

        $second = $this->stocked(['name' => 'Mới thêm']);

        $this->assertContains(route('products.show', $second), $this->sitemapUrls());
    }

    // --- robots meta / structured data ---

    public function test_private_and_account_pages_are_noindex(): void
    {
        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
        $client = User::where('email', 'client@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        foreach (['/login', '/register', '/forgot-password', '/cart'] as $url) {
            $this->get($url)->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        }
        foreach (['/account', '/orders', '/wishlist', '/notifications'] as $url) {
            $this->actingAs($client)->get($url)->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        }
        $this->actingAs($admin)->get('/admin')->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    public function test_public_pages_are_indexable(): void
    {
        $product = $this->stocked();

        foreach (['/', '/products', '/categories', "/products/{$product->slug}"] as $url) {
            $this->get($url)->assertOk()->assertDontSee('name="robots"', false);
        }
    }

    public function test_home_has_website_structured_data_with_search_action(): void
    {
        $response = $this->get('/')->assertOk();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $m);
        $schema = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('WebSite', $schema['@type']);
        $this->assertStringContainsString('{search_term_string}', $schema['potentialAction']['target']);
    }

    public function test_category_page_has_a_breadcrumb_trail_in_structured_data(): void
    {
        $root = Category::factory()->create(['name' => 'Thời trang']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Áo']);

        $response = $this->get("/categories/{$child->slug}")->assertOk();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $m);
        $names = collect(json_decode($m[1], true)['itemListElement'])->pluck('name')->all();
        $this->assertSame(['Trang chủ', 'Sản phẩm', 'Thời trang', 'Áo'], $names);
    }

    public function test_structured_data_cannot_be_broken_out_of_by_product_content(): void
    {
        $product = $this->stocked(['name' => 'Bad </script><script>alert(1)</script>', 'short_description' => '</script><img src=x onerror=alert(1)>']);

        $body = $this->get("/products/{$product->slug}")->assertOk()->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $body);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $body);
    }

    public function test_main_product_image_is_prioritised_and_others_are_lazy(): void
    {
        $product = $this->stocked();
        $product->images()->createMany([
            ['path' => 'products/a.jpg', 'is_primary' => true, 'sort_order' => 1],
            ['path' => 'products/b.jpg', 'is_primary' => false, 'sort_order' => 2],
        ]);

        $html = $this->get("/products/{$product->slug}")->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'fetchpriority="high"'));
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('width="800" height="800"', $html);
    }

    // --- caching ---

    public function test_catalog_cache_version_changes_on_every_catalog_write(): void
    {
        $version = CatalogCache::version();

        $category = Category::factory()->create();
        $this->assertGreaterThan($version, $afterCategory = CatalogCache::version());

        $product = Product::factory()->create(['category_id' => $category->id]);
        $this->assertGreaterThan($afterCategory, $afterProduct = CatalogCache::version());

        app(InventoryService::class)->receive($product, null, 1);
        $this->assertGreaterThan($afterProduct, $afterStock = CatalogCache::version());

        Review::factory()->create(['product_id' => $product->id]);
        $this->assertGreaterThan($afterStock, CatalogCache::version());

        Brand::factory()->create();
        $product->delete();
        $product->restore();
        $this->assertGreaterThan($afterStock, CatalogCache::version());
    }

    public function test_home_is_never_stale(): void
    {
        $this->stocked(['name' => 'Nổi bật A', 'is_featured' => true]);
        $this->get('/')->assertSee('Nổi bật A');

        $this->stocked(['name' => 'Nổi bật B', 'is_featured' => true]);
        $this->get('/')->assertSee('Nổi bật B');
    }

    public function test_home_json_ld_is_valid_json_with_context(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        $data = json_decode($m[1] ?? '', true);
        $this->assertIsArray($data, 'JSON-LD must be parseable (Blade must not treat @context as a directive)');
        $this->assertSame('https://schema.org', $data['@context']);
    }

    public function test_home_has_exactly_one_h1_even_when_the_hero_is_only_an_image(): void
    {
        Banner::create(['title' => 'Khuyến mãi lớn', 'image' => 'banners/x.jpg']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#<h1[\s>]#', $html));
        $this->assertStringContainsString('Khuyến mãi lớn', $html);
    }

    public function test_home_query_count_stays_small_and_independent_of_catalog_size(): void
    {
        $this->stocked(['name' => 'A', 'is_featured' => true]);
        $this->get('/')->assertOk(); // warm the caches
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $small = count(DB::getQueryLog());
        DB::flushQueryLog();

        foreach (range(1, 6) as $i) {
            $this->stocked(['name' => "Sản phẩm $i", 'is_featured' => true]);
        }
        $this->get('/')->assertOk(); // warm the caches again after the catalog changed
        DB::flushQueryLog();
        $this->get('/')->assertOk();
        $large = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($small, $large, 'an N+1 on the home page would grow with the catalog');
        $this->assertLessThan(30, $large);
    }

    public function test_navigation_reflects_category_changes_immediately(): void
    {
        $category = Category::factory()->create(['name' => 'Menu cũ']);
        $this->get('/')->assertSee('Menu cũ');

        $category->update(['name' => 'Menu mới']);

        $this->get('/')->assertSee('Menu mới')->assertDontSee('Menu cũ');
    }

    // --- N+1 guards ---

    public function test_lazy_loading_is_forbidden_outside_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
    }

    private function queryCount(callable $request): int
    {
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $request();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_listing_query_count_does_not_grow_with_the_number_of_products(): void
    {
        $category = Category::factory()->create();
        foreach (range(1, 2) as $i) {
            $this->stocked(['category_id' => $category->id]);
        }
        $small = $this->queryCount(fn () => $this->get('/products')->assertOk());

        foreach (range(1, 10) as $i) {
            $this->stocked(['category_id' => $category->id]);
        }
        $large = $this->queryCount(fn () => $this->get('/products')->assertOk());

        $this->assertSame($small, $large, 'an N+1 would make the second page run more queries');
    }

    public function test_product_page_query_count_does_not_grow_with_reviews_or_related_products(): void
    {
        $category = Category::factory()->create();
        $product = $this->stocked(['category_id' => $category->id]);
        // Baseline already has one related product and one review, so both blocks run their queries.
        $this->stocked(['category_id' => $category->id]);
        Review::factory()->approved()->create(['product_id' => $product->id]);
        $small = $this->queryCount(fn () => $this->get("/products/{$product->slug}")->assertOk());

        foreach (range(1, 3) as $i) {
            $this->stocked(['category_id' => $category->id]);
        }
        Review::factory()->approved()->count(5)->create(['product_id' => $product->id]);
        $large = $this->queryCount(fn () => $this->get("/products/{$product->slug}")->assertOk());

        $this->assertSame($small, $large);
    }
}
