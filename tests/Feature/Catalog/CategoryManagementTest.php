<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CategoryManagementTest extends CatalogTestCase
{
    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return ['name' => 'Áo thun', 'status' => 'active', 'sort_order' => 1, ...$override];
    }

    public function test_client_cannot_access_category_admin(): void
    {
        $this->actingAs($this->client)->get('/admin/categories')->assertForbidden();
    }

    public function test_manager_can_create_category_with_auto_slug_and_audit(): void
    {
        $this->actingAs($this->manager)->post('/admin/categories', $this->payload())->assertRedirect();

        $category = Category::firstOrFail();
        $this->assertSame('ao-thun', $category->slug);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'entity_type' => Category::class, 'entity_id' => $category->id]);
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload());
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload());

        $this->assertSame(['ao-thun', 'ao-thun-2'], Category::orderBy('id')->pluck('slug')->all());
    }

    public function test_explicit_slug_must_be_unique_and_well_formed(): void
    {
        Category::factory()->create(['slug' => 'taken']);

        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['slug' => 'taken']))->assertSessionHasErrors('slug');
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['slug' => 'Bad Slug!']))->assertSessionHasErrors('slug');
    }

    public function test_tree_is_limited_to_three_levels(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $grandchild = Category::factory()->childOf($child)->create();

        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['name' => 'Cấp 4', 'parent_id' => $grandchild->id]))
            ->assertSessionHasErrors('parent_id');
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['name' => 'Cấp 3', 'parent_id' => $child->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_moving_a_subtree_cannot_exceed_depth_or_create_cycles(): void
    {
        $a = Category::factory()->create();
        $b = Category::factory()->childOf($a)->create();
        $c = Category::factory()->childOf($b)->create();
        $other = Category::factory()->create();
        $otherChild = Category::factory()->childOf($other)->create();

        // Cycle: a under its own descendant c.
        $this->actingAs($this->admin)->put("/admin/categories/{$a->id}", $this->payload(['name' => $a->name, 'parent_id' => $c->id]))
            ->assertSessionHasErrors('parent_id');
        // Self as parent.
        $this->actingAs($this->admin)->put("/admin/categories/{$a->id}", $this->payload(['name' => $a->name, 'parent_id' => $a->id]))
            ->assertSessionHasErrors('parent_id');
        // Moving the 3-level tree under another child would make 4 levels.
        $this->actingAs($this->admin)->put("/admin/categories/{$a->id}", $this->payload(['name' => $a->name, 'parent_id' => $otherChild->id]))
            ->assertSessionHasErrors('parent_id');
        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_category_with_children_or_products_cannot_be_deleted(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->childOf($parent)->create();
        $withProducts = Category::factory()->create();
        Product::factory()->create(['category_id' => $withProducts->id]);

        $this->actingAs($this->admin)->delete("/admin/categories/{$parent->id}")->assertSessionHasErrors('notice');
        $this->actingAs($this->admin)->delete("/admin/categories/{$withProducts->id}")->assertSessionHasErrors('notice');

        $this->assertNotSoftDeleted($parent);
        $this->assertNotSoftDeleted($withProducts);
    }

    public function test_empty_category_can_be_deleted_and_restored(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/categories/{$category->id}")->assertRedirect(route('admin.categories.index'));
        $this->assertSoftDeleted($category);
        $this->actingAs($this->admin)->get('/admin/categories?trashed=1')->assertOk()->assertSee($category->name);

        $this->actingAs($this->admin)->post("/admin/categories/{$category->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($category);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore', 'entity_id' => $category->id]);
    }

    public function test_restoring_child_of_trashed_parent_moves_it_to_root(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->childOf($parent)->create();
        $child->delete();
        $parent->delete();

        $this->actingAs($this->admin)->post("/admin/categories/{$child->id}/restore");

        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_index_shows_tree_with_product_counts(): void
    {
        $root = Category::factory()->create(['name' => 'Gốc']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Con']);
        Product::factory()->count(2)->create(['category_id' => $child->id]);

        $this->actingAs($this->admin)->get('/admin/categories')->assertOk()->assertSeeInOrder(['Gốc', 'Con']);
    }

    public function test_image_upload_replace_and_remove(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]));
        $category = Category::firstOrFail();
        $first = $category->image;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->admin)->put("/admin/categories/{$category->id}", $this->payload(['image' => UploadedFile::fake()->image('b.png')]));
        Storage::disk('public')->assertMissing($first);
        $second = $category->fresh()->image;
        Storage::disk('public')->assertExists($second);

        $this->actingAs($this->admin)->put("/admin/categories/{$category->id}", $this->payload(['remove_image' => '1']));
        $this->assertNull($category->fresh()->image);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_rejects_non_image_and_oversized_uploads(): void
    {
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('image');
        $this->actingAs($this->admin)->post('/admin/categories', $this->payload(['image' => UploadedFile::fake()->image('big.jpg')->size(3000)]))
            ->assertSessionHasErrors('image');
        $this->assertSame(0, Category::count());
    }
}
