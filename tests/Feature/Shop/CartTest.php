<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\PriceCalculator;
use App\Services\InventoryService;

class CartTest extends ShopTestCase
{
    public function test_guest_can_add_and_view_cart(): void
    {
        $product = $this->product(150000, 5);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect(route('cart.show'));

        $this->get('/cart')->assertOk()->assertSee($product->name)->assertSee('300.000 ₫');
        $this->assertNull(Cart::firstOrFail()->user_id);
    }

    public function test_cart_page_with_several_lines_does_not_lazy_load(): void
    {
        $a = $this->product(100000, 5);
        $b = $this->product(200000, 5);

        $this->post("/cart/items", ["product_id" => $a->id, "quantity" => 1]);
        $this->post("/cart/items", ["product_id" => $b->id, "quantity" => 1]);

        $this->get("/cart")->assertOk()->assertSee($a->name)->assertSee($b->name);
    }

    public function test_adding_same_product_merges_lines(): void
    {
        $product = $this->product(100000, 10);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2]);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 3]);

        $this->assertSame(1, CartItem::count());
        $this->assertSame(5, CartItem::firstOrFail()->quantity);
    }

    public function test_quantity_is_capped_to_stock_with_notice(): void
    {
        $product = $this->product(100000, 3);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 8])->assertSessionHas('status');
        $this->assertSame(3, CartItem::firstOrFail()->quantity);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $this->assertSame(3, CartItem::firstOrFail()->quantity);
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = $this->product(100000, 0);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->assertSame(0, CartItem::count());
    }

    public function test_hidden_products_cannot_be_added(): void
    {
        $draft = $this->product(100000, 5, ['status' => 'draft']);
        $inactive = $this->product(100000, 5, ['category_id' => Category::factory()->create(['status' => 'inactive'])->id]);

        $this->post('/cart/items', ['product_id' => $draft->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->post('/cart/items', ['product_id' => $inactive->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->assertSame(0, CartItem::count());
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $product = $this->product(100000, 50);

        foreach ([0, -1, 'abc', 21] as $qty) {
            $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => $qty])->assertSessionHasErrors('quantity');
        }
        $this->post('/cart/items', ['product_id' => 999999, 'quantity' => 1])->assertSessionHasErrors('product_id');
    }

    public function test_variant_rules(): void
    {
        [$product, $variant] = $this->variantProduct(100000, 5);
        [, $foreign] = $this->variantProduct(100000, 5);
        $inactive = ProductVariant::factory()->create(['product_id' => $product->id, 'is_active' => false]);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->post('/cart/items', ['product_id' => $product->id, 'variant_id' => $foreign->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->post('/cart/items', ['product_id' => $product->id, 'variant_id' => $inactive->id, 'quantity' => 1])->assertSessionHasErrors('notice');
        $this->post('/cart/items', ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasNoErrors();

        $simple = $this->product(100000, 5);
        $this->post('/cart/items', ['product_id' => $simple->id, 'variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasErrors('notice');
    }

    public function test_update_and_remove_lines(): void
    {
        $product = $this->product(100000, 10);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $item = CartItem::firstOrFail();

        $this->patch("/cart/items/{$item->id}", ['quantity' => 4])->assertSessionHasNoErrors();
        $this->assertSame(4, $item->fresh()->quantity);

        $this->patch("/cart/items/{$item->id}", ['quantity' => 0])->assertSessionHasErrors('quantity');

        $this->delete("/cart/items/{$item->id}");
        $this->assertSame(0, CartItem::count());
    }

    public function test_cannot_touch_someone_elses_cart_line(): void
    {
        $product = $this->product(100000, 10);
        $alice = $this->customer();
        $this->actingAs($alice)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2]);
        $item = CartItem::firstOrFail();

        $this->actingAs($this->customer())->patch("/cart/items/{$item->id}", ['quantity' => 9])->assertNotFound();
        $this->actingAs($this->customer())->delete("/cart/items/{$item->id}")->assertNotFound();
        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_clear_cart(): void
    {
        $product = $this->product(100000, 10);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);

        $this->delete('/cart')->assertSessionHas('status');
        $this->assertSame(0, CartItem::count());
    }

    public function test_guest_cart_merges_into_user_cart_on_login_and_sums_quantities(): void
    {
        $a = $this->product(100000, 10);
        $b = $this->product(50000, 10);
        $user = $this->customer(['password' => 'secret1234']);
        $this->actingAs($user)->post('/cart/items', ['product_id' => $a->id, 'quantity' => 2]);
        auth()->logout();
        $this->flushSession();

        $this->post('/cart/items', ['product_id' => $a->id, 'quantity' => 3]);
        $this->post('/cart/items', ['product_id' => $b->id, 'quantity' => 1]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret1234'])->assertRedirect();

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(5, $cart->items()->where('product_id', $a->id)->value('quantity'));
        $this->assertSame(1, $cart->items()->where('product_id', $b->id)->value('quantity'));
        $this->assertSame(1, Cart::count());
    }

    public function test_guest_cart_is_kept_on_registration(): void
    {
        $product = $this->product(100000, 10);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2]);

        $this->post('/register', ['name' => 'Mới', 'email' => 'moi@example.com', 'password' => 'secret1234', 'password_confirmation' => 'secret1234']);

        $user = User::where('email', 'moi@example.com')->firstOrFail();
        $this->assertEquals(2, Cart::where('user_id', $user->id)->firstOrFail()->items()->sum('quantity'));
    }

    public function test_merge_drops_lines_that_sold_out_instead_of_failing_login(): void
    {
        $sold = $this->product(100000, 5);
        $user = $this->customer(['password' => 'secret1234']);
        $this->post('/cart/items', ['product_id' => $sold->id, 'quantity' => 1]);
        app(InventoryService::class)->adjustTo($sold, null, 0, 'Hết');

        $this->post('/login', ['email' => $user->email, 'password' => 'secret1234'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, CartItem::count());
    }

    // --- live pricing ---

    public function test_cart_shows_current_price_not_the_snapshot(): void
    {
        $product = $this->product(100000, 10);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $product->update(['price' => 120000]);

        $this->get('/cart')->assertOk()->assertSee('120.000 ₫')->assertSee('Giá của một số sản phẩm đã thay đổi');
    }

    public function test_unavailable_and_insufficient_lines_block_checkout(): void
    {
        $gone = $this->product(100000, 10);
        $low = $this->product(100000, 10);
        $user = $this->customer();
        $this->actingAs($user)->post('/cart/items', ['product_id' => $gone->id, 'quantity' => 1]);
        $this->actingAs($user)->post('/cart/items', ['product_id' => $low->id, 'quantity' => 5]);
        $gone->update(['status' => 'archived']);
        app(InventoryService::class)->adjustTo($low, null, 2, 'Kiểm kê');

        $summary = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user);

        $this->assertTrue($summary->hasBlockingIssues());
        // Only purchasable lines count towards the subtotal (the archived product is excluded).
        $this->assertSame(500000, $summary->subtotal);
        $this->actingAs($user)->get('/cart')->assertSee('Chỉ còn 2 sản phẩm')->assertSee('không còn được bán');
        $this->actingAs($user)->get('/checkout')->assertRedirect(route('cart.show'));
    }

    public function test_totals_shipping_and_included_vat(): void
    {
        $small = $this->product(100000, 10);
        $user = $this->customer();
        $this->actingAs($user)->post('/cart/items', ['product_id' => $small->id, 'quantity' => 2]);

        $summary = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user);
        $this->assertSame(200000, $summary->subtotal);
        $this->assertSame(30000, $summary->shipping);
        $this->assertSame(230000, $summary->total);
        $this->assertSame(20909, $summary->tax); // 230000 * 0.1 / 1.1
        $this->assertSame(300000, $summary->freeShippingRemaining());

        $this->actingAs($user)->post('/cart/items', ['product_id' => $small->id, 'quantity' => 3]);
        $summary = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user);
        $this->assertSame(500000, $summary->subtotal);
        $this->assertSame(0, $summary->shipping);
        $this->assertSame(500000, $summary->total);
    }

    public function test_cart_badge_counts_items(): void
    {
        $product = $this->product(100000, 10);
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 3]);

        $this->get('/')->assertSee('Giỏ hàng (3 sản phẩm)');
        $this->assertSame(3, app(CartService::class)->count(null));
    }

    public function test_empty_cart_page(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Giỏ hàng của bạn đang trống');
    }

    public function test_prune_command_deletes_only_old_guest_carts(): void
    {
        $old = Cart::create(['session_id' => 'x']);
        $fresh = Cart::create(['session_id' => 'y']);
        $userCart = Cart::create(['user_id' => $this->customer()->id]);
        Cart::whereKey([$old->id, $userCart->id])->update(['updated_at' => now()->subDays(60)]);

        $this->artisan('carts:prune')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($fresh);
        $this->assertModelExists($userCart);
    }
}
