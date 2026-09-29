<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Services\Cart\PriceCalculator;
use App\Services\CouponService;

class CouponTest extends ShopTestCase
{
    private function cartWith(int $price = 100000, int $qty = 2): array
    {
        $user = $this->customer();
        $product = $this->product($price, 20);
        $this->actingAs($user)->post('/cart/items', ['product_id' => $product->id, 'quantity' => $qty]);

        return [$user, $product];
    }

    public function test_percent_coupon_reduces_total_and_normalises_code(): void
    {
        [$user] = $this->cartWith(100000, 2);
        Coupon::factory()->percent(10)->create(['code' => 'SALE10']);

        $this->actingAs($user)->post('/cart/coupon', ['coupon' => ' sale10 '])->assertSessionHasNoErrors();

        $summary = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user);
        $this->assertSame(200000, $summary->subtotal);
        $this->assertSame(20000, $summary->discount);
        $this->assertSame(180000 + 30000, $summary->total);
        $this->actingAs($user)->get('/cart')->assertSee('SALE10')->assertSee('−20.000 ₫');
    }

    public function test_fixed_coupon_is_capped_at_the_subtotal_and_max_discount_applies(): void
    {
        $service = app(CouponService::class);

        $this->assertSame(200000, $service->discountFor(Coupon::factory()->fixed(500000)->make(), 200000));
        $this->assertSame(15000, $service->discountFor(Coupon::factory()->percent(50)->make(['max_discount' => 15000]), 200000));
        $this->assertSame(0, $service->discountFor(Coupon::factory()->percent(10)->make(), 0));
    }

    public function test_invalid_codes_are_rejected_with_reasons(): void
    {
        [$user] = $this->cartWith(100000, 1);
        Coupon::factory()->create(['code' => 'OFF', 'is_active' => false]);
        Coupon::factory()->create(['code' => 'EXPIRED', 'ends_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'FUTURE', 'starts_at' => now()->addDay()]);
        Coupon::factory()->create(['code' => 'USEDUP', 'usage_limit' => 1, 'used_count' => 1]);
        Coupon::factory()->create(['code' => 'BIGONLY', 'min_order_total' => 1000000]);
        $deleted = Coupon::factory()->create(['code' => 'GONE']);
        $deleted->delete();

        foreach (['NOPE', 'OFF', 'EXPIRED', 'FUTURE', 'USEDUP', 'BIGONLY', 'GONE'] as $code) {
            $this->actingAs($user)->post('/cart/coupon', ['coupon' => $code])->assertSessionHasErrors('coupon');
        }
        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    public function test_per_user_limit(): void
    {
        [$user] = $this->cartWith();
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'per_user_limit' => 1]);
        CouponUsage::create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => Order::create([
            'code' => 'X', 'subtotal' => 1, 'grand_total' => 1, 'shipping_address' => [], 'customer_name' => 'a', 'customer_email' => 'a@a.a', 'customer_phone' => '1',
        ])->id]);

        $this->actingAs($user)->post('/cart/coupon', ['coupon' => 'ONCE'])->assertSessionHasErrors('coupon');
    }

    public function test_coupon_that_becomes_invalid_is_ignored_and_reported(): void
    {
        [$user] = $this->cartWith();
        $coupon = Coupon::factory()->create(['code' => 'TEMP']);
        $this->actingAs($user)->post('/cart/coupon', ['coupon' => 'TEMP']);
        $coupon->update(['is_active' => false]);

        $summary = app(PriceCalculator::class)->summarize(Cart::firstOrFail(), $user);

        $this->assertSame(0, $summary->discount);
        $this->assertNotNull($summary->couponError);
        $this->actingAs($user)->get('/cart')->assertSee('Mã giảm giá đã bị bỏ qua');
    }

    public function test_remove_coupon(): void
    {
        [$user] = $this->cartWith();
        Coupon::factory()->create(['code' => 'TEMP']);
        $this->actingAs($user)->post('/cart/coupon', ['coupon' => 'TEMP']);

        $this->actingAs($user)->delete('/cart/coupon')->assertSessionHas('status');
        $this->assertNull(Cart::firstOrFail()->coupon_id);
    }

    public function test_applying_a_coupon_needs_a_cart(): void
    {
        Coupon::factory()->create(['code' => 'TEMP']);

        $this->post('/cart/coupon', ['coupon' => 'TEMP'])->assertNotFound();
    }
}
