<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\UploadedFile;

class PreviewAndImageOrderTest extends CatalogTestCase
{
    // --- staff preview of unpublished products ---

    public function test_customers_and_guests_still_get_404_for_unpublished_products(): void
    {
        $draft = Product::factory()->draft()->create();

        $this->get("/products/{$draft->slug}")->assertNotFound();
        $this->actingAs($this->client)->get("/products/{$draft->slug}")->assertNotFound();
    }

    public function test_staff_can_preview_drafts_archived_and_hidden_category_products_with_a_banner_and_noindex(): void
    {
        $draft = Product::factory()->draft()->create(['name' => 'Bản nháp']);
        $archived = Product::factory()->create(['status' => 'archived']);
        $hidden = Product::factory()->create(['category_id' => Category::factory()->create(['status' => 'inactive'])->id]);

        foreach ([$draft, $archived, $hidden] as $product) {
            $this->actingAs($this->manager)->get("/products/{$product->slug}")->assertOk()
                ->assertSee('Chế độ xem trước')->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        }
        $this->actingAs($this->admin)->get("/products/{$draft->slug}")->assertSee('Bản nháp')->assertSee('Chỉnh sửa');
    }

    public function test_preview_never_allows_buying_and_deleted_products_stay_404(): void
    {
        $draft = Product::factory()->draft()->create();
        app(InventoryService::class)->receive($draft, null, 5);

        $this->actingAs($this->manager)->get("/products/{$draft->slug}")->assertSee('disabled', false);
        $this->actingAs($this->manager)->post('/cart/items', ['product_id' => $draft->id, 'quantity' => 1])->assertSessionHasErrors('notice');

        $draft->delete();
        $this->actingAs($this->manager)->get("/products/{$draft->slug}")->assertNotFound();
    }

    public function test_public_products_show_no_preview_banner(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->manager)->get("/products/{$product->slug}")->assertOk()->assertDontSee('Chế độ xem trước');
    }

    // --- image order and alt text ---

    private function productWithImages(int $count = 3): Product
    {
        $product = Product::factory()->create();
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", [
            'images' => array_map(fn ($i) => UploadedFile::fake()->image("i{$i}.jpg"), range(1, $count)),
        ])->assertSessionHasNoErrors();

        return $product;
    }

    /** @return list<int> image ids in stored (sort_order) order */
    private function order(Product $product): array
    {
        return $product->images()->reorder()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
    }

    public function test_images_can_be_moved_up_and_down(): void
    {
        $product = $this->productWithImages();
        [$a, $b, $c] = $this->order($product);

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$c}/move", ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->assertSame([$a, $c, $b], $this->order($product));

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$a}/move", ['direction' => 'down']);
        $this->assertSame([$c, $a, $b], $this->order($product));
        $this->assertSame([1, 2, 3], $product->images()->reorder()->orderBy('sort_order')->pluck('sort_order')->all(), 'positions are renumbered without gaps or ties');
    }

    public function test_moving_past_the_ends_is_a_no_op_and_input_is_validated(): void
    {
        $product = $this->productWithImages();
        $ids = $this->order($product);

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$ids[0]}/move", ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$ids[2]}/move", ['direction' => 'down']);
        $this->assertSame($ids, $this->order($product));

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$ids[0]}/move", ['direction' => 'sideways'])->assertSessionHasErrors('direction');
    }

    public function test_storefront_gallery_follows_the_new_order_but_keeps_the_primary_first(): void
    {
        $product = $this->productWithImages();
        [$a, $b, $c] = $this->order($product);

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$c}/move", ['direction' => 'up']);

        $this->assertSame($a, $product->images()->first()->id, 'the primary image (first upload) is still shown first');
        $this->assertSame([$a, $c, $b], $product->images()->pluck('id')->all());
    }

    public function test_alt_text_can_be_set_cleared_and_is_validated(): void
    {
        $product = Product::factory()->create(['name' => 'Ghế xoay']);
        $this->actingAs($this->admin)->post("/admin/products/{$product->id}/images", ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $image = $product->images()->firstOrFail();

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$image->id}", ['alt' => '  Ghế xoay màu đen  '])->assertSessionHasNoErrors();
        $this->assertSame('Ghế xoay màu đen', $image->fresh()->alt);
        $this->get("/products/{$product->slug}")->assertSee('alt="Ghế xoay màu đen"', false);

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$image->id}", ['alt' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Ghế xoay', $image->fresh()->alt, 'an empty alt falls back to the product name');

        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$image->id}", ['alt' => str_repeat('x', 256)])->assertSessionHasErrors('alt');
    }

    public function test_actions_need_permission_and_stay_inside_their_product(): void
    {
        $product = $this->productWithImages(2);
        $other = $this->productWithImages(1);
        $foreign = $this->order($other)[0];
        [$mine] = $this->order($product);

        $this->actingAs($this->client)->patch("/admin/products/{$product->id}/images/{$mine}/move", ['direction' => 'down'])->assertForbidden();
        $this->actingAs($this->client)->patch("/admin/products/{$product->id}/images/{$mine}", ['alt' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$foreign}/move", ['direction' => 'up'])->assertNotFound();
        $this->actingAs($this->admin)->patch("/admin/products/{$product->id}/images/{$foreign}", ['alt' => 'x'])->assertNotFound();
    }

    public function test_edit_page_shows_order_and_alt_controls(): void
    {
        $product = $this->productWithImages(2);

        $this->actingAs($this->admin)->get("/admin/products/{$product->id}/edit")->assertOk()
            ->assertSee('Chuyển ra sau')->assertSee('Mô tả ảnh (alt)', false);
    }
}
