<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Banner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BannerTest extends CatalogTestCase
{
    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return ['title' => 'Khuyến mãi mùa thu', 'link' => '/products', 'sort_order' => 1, 'is_active' => '1', 'image' => UploadedFile::fake()->image('b.jpg', 1200, 400), ...$override];
    }

    public function test_client_is_forbidden(): void
    {
        $this->actingAs($this->client)->get('/admin/banners')->assertForbidden();
    }

    public function test_manager_creates_a_banner_with_audit_and_stored_image(): void
    {
        $this->actingAs($this->manager)->post('/admin/banners', $this->payload())->assertRedirect();

        $banner = Banner::firstOrFail();
        Storage::disk('public')->assertExists($banner->image);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'entity_type' => Banner::class, 'entity_id' => $banner->id]);
        $this->actingAs($this->manager)->get('/admin/banners')->assertOk()->assertSee('Khuyến mãi mùa thu')->assertSee('Đang hiển thị');
    }

    public function test_image_is_required_on_create_but_optional_on_update_and_replaced_cleanly(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['image' => null]))->assertSessionHasErrors('image');

        $this->actingAs($this->admin)->post('/admin/banners', $this->payload());
        $banner = Banner::firstOrFail();
        $first = $banner->image;

        $this->actingAs($this->admin)->put("/admin/banners/{$banner->id}", $this->payload(['title' => 'Đổi tên', 'image' => null]))->assertSessionHasNoErrors();
        $this->assertSame([$first, 'Đổi tên'], [$banner->fresh()->image, $banner->fresh()->title]);

        $this->actingAs($this->admin)->put("/admin/banners/{$banner->id}", $this->payload());
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($banner->fresh()->image);
    }

    public function test_links_must_be_relative_or_http(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,x', '//evil.com', 'ftp://x', 'not a link'] as $bad) {
            $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['link' => $bad]))->assertSessionHasErrors('link');
        }
        foreach (['/categories/ao', 'https://example.com/sale', ''] as $ok) {
            $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['link' => $ok]))->assertSessionHasNoErrors();
        }
    }

    public function test_non_image_and_bad_dates_are_rejected(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['image' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')]))->assertSessionHasErrors('image');
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['starts_at' => '2026-10-10T00:00', 'ends_at' => '2026-10-01T00:00']))->assertSessionHasErrors('ends_at');
        $this->assertSame(0, Banner::count());
    }

    public function test_home_shows_only_live_banners_in_order_and_falls_back_to_the_hero(): void
    {
        $this->get('/')->assertSee('lan tỏa phong cách')->assertDontSee('banner-img', false);

        $mk = fn (array $a) => Banner::create($a + ['image' => 'banners/x.jpg']);
        $mk(['title' => 'Thứ hai', 'sort_order' => 2]);
        $mk(['title' => 'Thứ nhất', 'sort_order' => 1, 'link' => '/products']);
        $mk(['title' => 'Đã tắt', 'is_active' => false]);
        $mk(['title' => 'Hết hạn', 'ends_at' => now()->subDay()]);
        $mk(['title' => 'Chưa tới', 'starts_at' => now()->addDay()]);
        $deleted = $mk(['title' => 'Đã xoá']);
        $deleted->delete();

        $this->get('/')->assertOk()->assertSeeInOrder(['alt="Thứ nhất"', 'alt="Thứ hai"'], false)
            ->assertDontSee('Đã tắt')->assertDontSee('Hết hạn')->assertDontSee('Chưa tới')->assertDontSee('Đã xoá')
            ->assertDontSee('lan tỏa phong cách');
    }

    public function test_caption_and_button_show_over_the_banner_only_when_enabled(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['title' => 'Chữ trên ảnh', 'link' => '/products', 'show_caption' => '1']))->assertRedirect();
        $this->assertTrue(Banner::firstOrFail()->show_caption);
        $this->get('/')->assertSee('banner-caption', false)->assertSee('Chữ trên ảnh')->assertSee('Mua ngay');

        Banner::query()->update(['show_caption' => false]);
        $this->get('/')->assertDontSee('banner-caption', false);
    }

    public function test_accent_text_shows_on_full_layout_only_with_overlay(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['accent_text' => 'Chữ viết tay', 'show_caption' => '1', 'text_position' => 'right']))->assertRedirect();
        $this->get('/')->assertSee('banner-accent--right', false)->assertSee('Chữ viết tay');

        Banner::query()->update(['show_caption' => false]);
        $this->get('/')->assertDontSee('Chữ viết tay');
    }

    public function test_split_layout_renders_all_text_fields_and_needs_no_image(): void
    {
        $data = $this->payload(['layout' => 'split_left', 'eyebrow' => 'Dòng nhỏ', 'subtitle' => 'Mô tả ngắn', 'button_text' => 'Xem ngay', 'accent_text' => 'Viết tay', 'link' => '/products']);
        unset($data['image']);
        $this->actingAs($this->admin)->post('/admin/banners', $data)->assertRedirect();

        $this->get('/')->assertSee('Dòng nhỏ')->assertSee('Mô tả ngắn')->assertSee('Xem ngay')->assertSee('Viết tay')->assertSee('flex-md-row-reverse', false);
    }

    public function test_full_layout_still_requires_an_image_and_layout_is_validated(): void
    {
        $data = $this->payload();
        unset($data['image']);
        $this->actingAs($this->admin)->post('/admin/banners', $data)->assertSessionHasErrors('image');
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['layout' => 'diagonal']))->assertSessionHasErrors('layout');
    }

    public function test_home_updates_immediately_after_a_banner_change(): void
    {
        $this->get('/')->assertDontSee('alt="Mới"', false);

        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['title' => 'Mới']));

        $this->get('/')->assertSee('alt="Mới"', false);
    }

    public function test_titles_are_escaped_and_delete_is_soft_with_audit(): void
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->payload(['title' => '"><script>alert(1)</script>']));
        $banner = Banner::firstOrFail();

        $this->get('/')->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($this->admin)->delete("/admin/banners/{$banner->id}");
        $this->assertSoftDeleted($banner);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delete', 'entity_id' => $banner->id]);
    }
}
