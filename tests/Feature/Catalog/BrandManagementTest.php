<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BrandManagementTest extends CatalogTestCase
{
    public function test_client_is_forbidden(): void
    {
        $this->actingAs($this->client)->get('/admin/brands')->assertForbidden();
    }

    public function test_create_update_with_logo(): void
    {
        $this->actingAs($this->manager)->post('/admin/brands', [
            'name' => 'Nordic', 'status' => 'active', 'logo' => UploadedFile::fake()->image('l.png'),
        ])->assertRedirect();

        $brand = Brand::firstOrFail();
        $this->assertSame('nordic', $brand->slug);
        Storage::disk('public')->assertExists($brand->logo);

        $this->actingAs($this->manager)->put("/admin/brands/{$brand->id}", ['name' => 'Nordic 2', 'status' => 'inactive', 'remove_logo' => '1'])
            ->assertSessionHasNoErrors();
        $brand->refresh();
        $this->assertSame('Nordic 2', $brand->name);
        $this->assertNull($brand->logo);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'entity_type' => Brand::class, 'entity_id' => $brand->id]);
    }

    public function test_brand_with_products_cannot_be_deleted(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);

        $this->actingAs($this->admin)->delete("/admin/brands/{$brand->id}")->assertSessionHasErrors('notice');
        $this->assertNotSoftDeleted($brand);
    }

    public function test_delete_restore_and_search(): void
    {
        $brand = Brand::factory()->create(['name' => 'Zeta']);

        $this->actingAs($this->admin)->get('/admin/brands?q=Zet')->assertOk()->assertSee('Zeta');
        $this->actingAs($this->admin)->get('/admin/brands?q=nomatch')->assertOk()->assertDontSee('Zeta');

        $this->actingAs($this->admin)->delete("/admin/brands/{$brand->id}");
        $this->assertSoftDeleted($brand);
        $this->actingAs($this->admin)->post("/admin/brands/{$brand->id}/restore");
        $this->assertNotSoftDeleted($brand);
    }

    public function test_slug_is_unique_across_soft_deleted_brands(): void
    {
        $old = Brand::factory()->create(['name' => 'Kaze', 'slug' => 'kaze']);
        $old->delete();

        $this->actingAs($this->admin)->post('/admin/brands', ['name' => 'Kaze', 'status' => 'active'])->assertSessionHasNoErrors();

        $this->assertSame('kaze-2', Brand::where('name', 'Kaze')->firstOrFail()->slug);
    }
}
