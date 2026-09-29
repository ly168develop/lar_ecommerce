<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Inventory;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\InventoryService;

class InventoryAdminTest extends CatalogTestCase
{
    private Product $product;

    private Inventory $inventory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['name' => 'Ghế xoay']);
        app(InventoryService::class)->receive($this->product, null, 10);
        $this->inventory = Inventory::firstOrFail();
    }

    public function test_client_is_forbidden(): void
    {
        $this->actingAs($this->client)->get('/admin/inventory')->assertForbidden();
    }

    public function test_index_and_low_stock_filter(): void
    {
        $low = Product::factory()->create(['name' => 'Bàn học']);
        app(InventoryService::class)->receive($low, null, 2);

        $this->actingAs($this->manager)->get('/admin/inventory')->assertOk()->assertSee('Ghế xoay')->assertSee('Bàn học');
        $this->actingAs($this->manager)->get('/admin/inventory?low=1')->assertOk()->assertSee('Bàn học')->assertDontSee('Ghế xoay');
        $this->actingAs($this->manager)->get('/admin/inventory?q=Ghế')->assertOk()->assertSee('Ghế xoay')->assertDontSee('Bàn học');
    }

    public function test_receive_stock(): void
    {
        $this->actingAs($this->manager)->post("/admin/inventory/{$this->inventory->id}/receive", ['quantity' => 5, 'note' => 'PO-9'])
            ->assertSessionHasNoErrors();

        $this->assertSame(15, $this->inventory->fresh()->quantity);
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'purchase', 'quantity_change' => 5, 'note' => 'PO-9', 'created_by' => $this->manager->id]);
    }

    public function test_adjust_requires_reason_and_non_negative(): void
    {
        $url = "/admin/inventory/{$this->inventory->id}/adjust";

        $this->actingAs($this->manager)->post($url, ['new_quantity' => 3])->assertSessionHasErrors('reason');
        $this->actingAs($this->manager)->post($url, ['new_quantity' => -1, 'reason' => 'x'])->assertSessionHasErrors('new_quantity');
        $this->assertSame(10, $this->inventory->fresh()->quantity);

        $this->actingAs($this->manager)->post($url, ['new_quantity' => 3, 'reason' => 'Kiểm kê'])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->inventory->fresh()->quantity);
        $this->assertDatabaseHas('inventory_transactions', ['type' => 'adjustment', 'quantity_change' => -7, 'note' => 'Kiểm kê']);
    }

    public function test_receive_rejects_zero_or_negative(): void
    {
        $this->actingAs($this->manager)->post("/admin/inventory/{$this->inventory->id}/receive", ['quantity' => 0])->assertSessionHasErrors('quantity');
    }

    public function test_threshold_update_is_audited(): void
    {
        $this->actingAs($this->manager)->patch("/admin/inventory/{$this->inventory->id}/threshold", ['low_stock_threshold' => 20])->assertSessionHasNoErrors();

        $this->assertSame(20, $this->inventory->fresh()->low_stock_threshold);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'entity_type' => Inventory::class, 'entity_id' => $this->inventory->id]);
    }

    public function test_view_only_staff_cannot_adjust(): void
    {
        $role = Role::create(['name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->sync(Permission::whereIn('slug', ['admin.access', 'inventory.view'])->pluck('id'));
        $viewer = User::factory()->create();
        $viewer->roles()->sync([$role->id]);

        $this->actingAs($viewer)->get("/admin/inventory/{$this->inventory->id}")->assertOk()->assertDontSee('Nhập kho');
        $this->actingAs($viewer)->post("/admin/inventory/{$this->inventory->id}/receive", ['quantity' => 1])->assertForbidden();
        $this->actingAs($viewer)->post("/admin/inventory/{$this->inventory->id}/adjust", ['new_quantity' => 1, 'reason' => 'x'])->assertForbidden();
        $this->assertSame(10, $this->inventory->fresh()->quantity);
    }

    public function test_show_lists_history(): void
    {
        $this->actingAs($this->admin)->get("/admin/inventory/{$this->inventory->id}")
            ->assertOk()->assertSee('Ghế xoay')->assertSee('Nhập hàng')->assertSee('+10');
    }

    public function test_deleted_product_inventory_page_still_works(): void
    {
        $this->product->delete();

        $this->actingAs($this->admin)->get("/admin/inventory/{$this->inventory->id}")->assertOk()->assertSee('Ghế xoay');
    }
}
