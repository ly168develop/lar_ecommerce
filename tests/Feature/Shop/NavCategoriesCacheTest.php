<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NavCategoriesCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_nav_renders_from_a_serializing_cache_store(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();

        $root = Category::factory()->create(['name' => 'Thoi trang', 'slug' => 'thoi-trang']);
        Category::factory()->create(['name' => 'Ao thun', 'slug' => 'ao-thun', 'parent_id' => $root->id]);

        foreach ([1, 2] as $_) { // second request is served from the cache
            $this->get('/products')->assertOk()->assertSee('Ao thun')->assertSee('categories/ao-thun', false);
        }

        Cache::flush();
    }

    public function test_home_renders_repeatedly_with_a_serializing_cache_store(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();

        foreach ([1, 2] as $_) {
            $this->get('/')->assertOk();
        }

        Cache::flush();
    }
}
