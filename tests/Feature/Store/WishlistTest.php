<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $product = Product::factory()->create();

        $this->post("/wishlist/{$product->slug}")->assertRedirect(route('login'));
        $this->get('/wishlist')->assertRedirect(route('login'));
        $this->assertSame(0, WishlistItem::count());
    }

    public function test_add_is_idempotent_and_remove_works(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->post("/wishlist/{$product->slug}")->assertSessionHas('status');
        $this->actingAs($user)->post("/wishlist/{$product->slug}");
        $this->assertSame(1, WishlistItem::count());
        $this->assertTrue($product->wishlistedBy($user));

        $this->actingAs($user)->delete("/wishlist/{$product->slug}");
        $this->assertSame(0, WishlistItem::count());
        $this->assertFalse($product->wishlistedBy($user));
    }

    public function test_only_visible_products_can_be_added(): void
    {
        $user = User::factory()->create();
        $draft = Product::factory()->draft()->create();
        $inactiveCategory = Product::factory()->create(['category_id' => Category::factory()->create(['status' => 'inactive'])->id]);

        $this->actingAs($user)->post("/wishlist/{$draft->slug}")->assertNotFound();
        $this->actingAs($user)->post("/wishlist/{$inactiveCategory->slug}")->assertNotFound();
        $this->assertSame(0, WishlistItem::count());
    }

    public function test_wishlists_are_private_per_user(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Món của Alice']);
        $this->actingAs($alice)->post("/wishlist/{$product->slug}");

        $this->actingAs($alice)->get('/wishlist')->assertOk()->assertSee('Món của Alice');
        $this->actingAs($bob)->get('/wishlist')->assertOk()->assertDontSee('Món của Alice')->assertSee('đang trống');
        $this->actingAs($bob)->delete("/wishlist/{$product->slug}");
        $this->assertSame(1, WishlistItem::count());
    }

    public function test_wishlist_hides_products_that_stop_being_visible(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Sẽ bị ẩn']);
        $this->actingAs($user)->post("/wishlist/{$product->slug}");
        $product->update(['status' => 'draft']);

        $this->actingAs($user)->get('/wishlist')->assertOk()->assertDontSee('Sẽ bị ẩn');
    }

    public function test_header_badge_and_button_state_reflect_the_wishlist(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $this->actingAs($user)->post("/wishlist/{$product->slug}");

        $this->actingAs($user)->get('/')->assertSee('Yêu thích (1 sản phẩm)');
        $this->actingAs($user)->get("/products/{$product->slug}")->assertSee('Đã có trong yêu thích')->assertSee('aria-pressed="true"', false);
        $this->actingAs(User::factory()->create())->get("/products/{$product->slug}")->assertSee('Lưu vào yêu thích')->assertSee('aria-pressed="false"', false);
    }

    public function test_guest_sees_login_link_instead_of_toggle(): void
    {
        $product = Product::factory()->create();

        $this->get("/products/{$product->slug}")->assertSee('Đăng nhập để lưu');
    }
}
