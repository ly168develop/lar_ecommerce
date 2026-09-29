<?php

declare(strict_types=1);

namespace Tests\Feature\Shop;

use App\Models\Coupon;
use App\Models\User;
use Database\Seeders\UserSeeder;

class CouponAdminTest extends ShopTestCase
{
    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return ['code' => 'sale10', 'type' => 'percent', 'value' => 10, 'min_order_total' => 100000, 'is_active' => 1, ...$override];
    }

    public function test_client_is_forbidden(): void
    {
        $this->actingAs($this->customer())->get('/admin/coupons')->assertForbidden();
    }

    public function test_manager_creates_coupon_with_normalised_code_and_audit(): void
    {
        $this->actingAs($this->manager)->post('/admin/coupons', $this->payload())->assertRedirect();

        $coupon = Coupon::firstOrFail();
        $this->assertSame('SALE10', $coupon->code);
        $this->assertSame(0, $coupon->used_count);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'entity_type' => Coupon::class, 'entity_id' => $coupon->id]);
        $this->actingAs($this->manager)->get('/admin/coupons')->assertOk()->assertSee('SALE10')->assertSee('10%');
    }

    public function test_validation(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);

        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['code' => 'taken']))->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['code' => 'bad code!']))->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['value' => 150]))->assertSessionHasErrors('value');
        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['type' => 'fixed', 'value' => 150000]))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['code' => 'DATES', 'starts_at' => '2026-10-10T00:00', 'ends_at' => '2026-10-01T00:00']))
            ->assertSessionHasErrors('ends_at');
        $this->actingAs($this->admin)->post('/admin/coupons', $this->payload(['code' => 'TYPE', 'type' => 'bogus']))->assertSessionHasErrors('type');
    }

    public function test_update_cannot_change_usage_counter_and_delete_is_soft(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'KEEP', 'used_count' => 3]);

        $this->actingAs($this->admin)->put("/admin/coupons/{$coupon->id}", $this->payload(['code' => 'KEEP', 'value' => 20, 'used_count' => 0]))
            ->assertSessionHasNoErrors();
        $this->assertSame(20, $coupon->fresh()->value);
        $this->assertSame(3, $coupon->fresh()->used_count);

        $this->actingAs($this->admin)->delete("/admin/coupons/{$coupon->id}");
        $this->assertSoftDeleted($coupon);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delete', 'entity_id' => $coupon->id]);
    }
}
