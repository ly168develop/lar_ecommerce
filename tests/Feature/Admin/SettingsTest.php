<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cart\PriceCalculator;
use App\Services\InventoryService;
use App\Services\SettingsService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return [
            'store_name' => 'Cửa hàng Mẫu', 'store_tagline' => 'Chất lượng thật', 'store_phone' => '0901 234 567', 'store_email' => 'shop@example.com',
            'store_address' => '1 Lê Lợi, Q1', 'seo_description' => 'Mô tả SEO riêng', 'shipping_flat_rate' => 25000, 'shipping_free_threshold' => 400000,
            ...$override,
        ];
    }

    public function test_defaults_come_from_config_when_nothing_is_stored(): void
    {
        $settings = app(SettingsService::class);

        $this->assertSame(config('app.name'), $settings->get('store.name'));
        $this->assertSame(30000, $settings->int('shipping.flat_rate'));
        $this->assertSame(500000, $settings->int('shipping.free_threshold'));
        $this->assertNull($settings->get('store.phone'));
    }

    public function test_only_users_with_the_permission_can_change_settings(): void
    {
        $this->get('/admin/settings')->assertRedirect(route('login'));
        $this->actingAs(User::where('email', 'client@example.com')->firstOrFail())->get('/admin/settings')->assertForbidden();

        $this->actingAs($this->manager)->get('/admin/settings')->assertOk()->assertSee('chỉ có quyền xem');
        $this->actingAs($this->manager)->put('/admin/settings', $this->payload())->assertForbidden();
        $this->assertSame(0, Setting::count());
    }

    public function test_admin_saves_settings_and_they_take_effect_and_are_audited(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload())->assertSessionHasNoErrors()->assertSessionHas('status', 'Đã lưu 8 thay đổi.');

        $settings = app(SettingsService::class);
        $this->assertSame(['Cửa hàng Mẫu', 25000, 400000], [$settings->get('store.name'), $settings->int('shipping.flat_rate'), $settings->int('shipping.free_threshold')]);
        $this->assertSame(8, AuditLog::where('action', 'settings_change')->where('user_id', $this->admin->id)->count());

        $this->get('/')->assertSee('Cửa hàng Mẫu')->assertSee('Chất lượng thật')->assertSee('tel:0901234567', false)->assertSee('shop@example.com')
            ->assertSee('1 Lê Lợi, Q1')->assertSee('<meta name="description" content="Mô tả SEO riêng">', false)
            ->assertSee('<title>Trang chủ · Cửa hàng Mẫu</title>', false);
    }

    public function test_saving_unchanged_values_records_nothing(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload());
        $audits = AuditLog::count();

        $this->actingAs($this->admin)->put('/admin/settings', $this->payload())->assertSessionHas('status', 'Không có thay đổi nào.');

        $this->assertSame($audits, AuditLog::count());
    }

    public function test_clearing_an_optional_field_returns_to_the_default(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload());
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload(['store_phone' => '', 'store_name' => 'Tên khác']));

        $this->assertNull(app(SettingsService::class)->get('store.phone'));
        $this->get('/')->assertDontSee('tel:');
    }

    public function test_validation(): void
    {
        foreach ([
            ['store_name', ''], ['store_name', str_repeat('x', 101)], ['store_phone', 'abc'], ['store_email', 'nope'],
            ['shipping_flat_rate', -1], ['shipping_flat_rate', 'x'], ['shipping_free_threshold', ''], ['seo_description', str_repeat('x', 321)],
        ] as [$field, $value]) {
            $this->actingAs($this->admin)->put('/admin/settings', $this->payload([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Setting::count());
    }

    public function test_unknown_keys_cannot_be_written(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload(['app_debug' => 'true', 'mail_password' => 'x']));

        $this->assertSame(['seo.description', 'shipping.flat_rate', 'shipping.free_threshold', 'store.address', 'store.email', 'store.name', 'store.phone', 'store.tagline'],
            Setting::get()->map(fn ($s) => "{$s->group}.{$s->key}")->sort()->values()->all());
    }

    public function test_shipping_settings_drive_the_cart_totals(): void
    {
        $product = Product::factory()->create(['price' => 100000]);
        app(InventoryService::class)->receive($product, null, 10);
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload(['shipping_flat_rate' => 12345, 'shipping_free_threshold' => 150000]));

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $cart = Cart::firstOrFail();
        $calc = app(PriceCalculator::class);
        $this->assertSame(12345, $calc->summarize($cart)->shipping);
        $this->assertSame(50000, $calc->summarize($cart)->freeShippingRemaining());

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $this->assertSame(0, $calc->summarize($cart->fresh())->shipping);
    }

    public function test_values_are_escaped_in_the_storefront(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->payload(['store_name' => '<script>alert(1)</script>', 'store_address' => '"><img src=x onerror=alert(1)>']));

        $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
