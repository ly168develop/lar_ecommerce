<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Orders\OrderService;
use App\Services\ReviewService;
use Tests\Feature\Orders\OrderTestCase;

class ReviewTest extends OrderTestCase
{
    /** Buy and receive the product so the customer becomes eligible. */
    private function deliver(?User $user = null, ?Product $product = null): Product
    {
        $product ??= $this->product(100000, 20);
        $order = $this->placeOrder($user ?? $this->owner, $product, 1);
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping, OrderStatus::Delivered] as $step) {
            $order = app(OrderService::class)->transition($order, $step, $this->manager);
        }

        return $product;
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return ['rating' => 5, 'title' => 'Rất tốt', 'body' => "Chất lượng ổn.\nSẽ mua lại.", ...$override];
    }

    public function test_only_buyers_with_a_delivered_order_can_review(): void
    {
        $product = $this->product(100000, 20);
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload())->assertSessionHasErrors('notice');

        // Ordered but not delivered yet: still not allowed.
        $this->placeOrder($this->owner, $product, 1);
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload())->assertSessionHasErrors('notice');
        $this->assertSame(0, Review::count());
    }

    public function test_cancelled_or_refunded_purchases_do_not_qualify(): void
    {
        $product = $this->product(100000, 20);
        $order = $this->placeOrder($this->owner, $product, 1);
        app(OrderService::class)->transition($order, OrderStatus::Cancelled, $this->manager);

        $this->assertFalse(app(ReviewService::class)->canReview($this->owner, $product));
    }

    public function test_verified_buyer_review_starts_pending_and_is_linked_to_the_purchase(): void
    {
        $product = $this->deliver();

        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload())
            ->assertRedirect(route('products.show', $product).'#reviews')->assertSessionHas('status');

        $review = Review::firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertTrue($review->is_verified_purchase);
        $this->assertNotNull($review->order_item_id);
        $this->assertSame($this->owner->id, $review->user_id);
        $this->assertEquals(0, $product->fresh()->rating_count, 'pending reviews do not count');
    }

    public function test_request_cannot_set_status_verified_flag_or_owner(): void
    {
        $product = $this->deliver();

        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload([
            'status' => 'approved', 'is_verified_purchase' => 0, 'user_id' => 999, 'product_id' => 999, 'order_item_id' => 999,
        ]));

        $review = Review::firstOrFail();
        $this->assertSame([ReviewStatus::Pending, true, $this->owner->id, $product->id], [$review->status, $review->is_verified_purchase, $review->user_id, $review->product_id]);
    }

    public function test_one_review_per_customer_per_product(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());

        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['rating' => 1]))->assertSessionHasErrors('notice');
        $this->assertSame(1, Review::count());
    }

    public function test_validation(): void
    {
        $product = $this->deliver();

        foreach ([0, 6, 'x', null] as $rating) {
            $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['rating' => $rating]))->assertSessionHasErrorsIn('review', 'rating');
        }
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['title' => str_repeat('x', 101)]))->assertSessionHasErrorsIn('review', 'title');
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['body' => str_repeat('x', 2001)]))->assertSessionHasErrorsIn('review', 'body');
        $this->assertSame(0, Review::count());
    }

    public function test_rating_only_review_is_allowed(): void
    {
        $product = $this->deliver();

        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", ['rating' => 4])->assertSessionHasNoErrors();
        $this->assertNull(Review::firstOrFail()->body);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $product = $this->product(100000, 5);

        $this->post("/products/{$product->slug}/reviews", $this->payload())->assertRedirect(route('login'));
    }

    // --- moderation ---

    public function test_moderation_controls_visibility_and_the_rating_summary(): void
    {
        $product = $this->deliver();
        $second = $this->customer();
        $this->deliver($second, $product);
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['rating' => 5, 'body' => 'Bài của Alice']));
        $this->actingAs($second)->post("/products/{$product->slug}/reviews", $this->payload(['rating' => 2, 'body' => 'Bài của Bob']));
        [$a, $b] = [Review::where('user_id', $this->owner->id)->firstOrFail(), Review::where('user_id', $second->id)->firstOrFail()];

        $this->actingAs($this->customer())->get("/products/{$product->slug}")->assertDontSee('Bài của Alice')->assertDontSee('Bài của Bob')->assertSee('Chưa có đánh giá nào');

        $this->actingAs($this->manager)->patch("/admin/reviews/{$a->id}", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->patch("/admin/reviews/{$b->id}", ['status' => 'approved']);
        $product->refresh();
        $this->assertSame([2, '3.50'], [$product->rating_count, (string) $product->rating_avg]);
        $this->actingAs($this->customer())->get("/products/{$product->slug}")->assertSee('Bài của Alice')->assertSee('Bài của Bob')->assertSee('Đã mua hàng')->assertSee('3,5', false);

        $this->actingAs($this->manager)->patch("/admin/reviews/{$b->id}", ['status' => 'rejected']);
        $product->refresh();
        $this->assertSame([1, '5.00'], [$product->rating_count, (string) $product->rating_avg]);
        $this->actingAs($this->customer())->get("/products/{$product->slug}")->assertSee('Bài của Alice')->assertDontSee('Bài của Bob');

        $this->assertDatabaseHas('audit_logs', ['action' => 'moderate', 'entity_id' => $b->id, 'user_id' => $this->manager->id]);
    }

    public function test_deleting_a_review_updates_the_rating(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());
        $review = Review::firstOrFail();
        $this->actingAs($this->manager)->patch("/admin/reviews/{$review->id}", ['status' => 'approved']);
        $this->assertEquals(1, $product->fresh()->rating_count);

        $this->actingAs($this->manager)->delete("/admin/reviews/{$review->id}")->assertSessionHasNoErrors();

        $this->assertSoftDeleted($review);
        $this->assertEquals(0, $product->fresh()->rating_count);
        $this->assertEquals(0, $product->fresh()->rating_avg);
    }

    public function test_moderation_needs_the_permission_and_a_valid_status(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());
        $review = Review::firstOrFail();

        $this->actingAs($this->owner)->patch("/admin/reviews/{$review->id}", ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->owner)->get('/admin/reviews')->assertForbidden();

        $role = Role::create(['name' => 'Ops', 'slug' => 'ops']);
        $role->permissions()->sync(Permission::whereIn('slug', ['admin.access', 'dashboard.view'])->pluck('id'));
        $ops = User::factory()->create();
        $ops->roles()->sync([$role->id]);
        $this->actingAs($ops)->patch("/admin/reviews/{$review->id}", ['status' => 'approved'])->assertForbidden();

        $this->actingAs($this->manager)->patch("/admin/reviews/{$review->id}", ['status' => 'pending'])->assertSessionHasErrors('notice');
        $this->actingAs($this->manager)->patch("/admin/reviews/{$review->id}", ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }

    public function test_admin_list_shows_the_queue_first_and_filters(): void
    {
        $p = $this->product(100000, 5);
        Review::factory()->approved()->create(['product_id' => $p->id, 'title' => 'Tiêu đề Alpha', 'rating' => 5]);
        Review::factory()->create(['product_id' => $p->id, 'title' => 'Tiêu đề Beta', 'rating' => 2]);
        Review::factory()->rejected()->create(['product_id' => $p->id, 'title' => 'Tiêu đề Gamma', 'rating' => 1]);

        $this->actingAs($this->manager)->get('/admin/reviews')->assertOk()->assertSeeInOrder(['Tiêu đề Beta', 'Tiêu đề Alpha']);
        $this->actingAs($this->manager)->get('/admin/reviews?status=rejected')->assertSee('Tiêu đề Gamma')->assertDontSee('Tiêu đề Beta');
        $this->actingAs($this->manager)->get('/admin/reviews?rating=5')->assertSee('Tiêu đề Alpha')->assertDontSee('Tiêu đề Gamma');
        $this->actingAs($this->manager)->get('/admin/reviews?status=nope')->assertSessionHasErrors('status');
    }

    // --- editing / deleting your own ---

    public function test_editing_an_approved_review_sends_it_back_to_moderation(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());
        $review = Review::firstOrFail();
        $this->actingAs($this->manager)->patch("/admin/reviews/{$review->id}", ['status' => 'approved']);
        $this->assertEquals(1, $product->fresh()->rating_count);

        $this->actingAs($this->owner)->put("/reviews/{$review->id}", $this->payload(['rating' => 1, 'body' => 'Đổi ý']))->assertSessionHasNoErrors();

        $this->assertSame([ReviewStatus::Pending, 1], [$review->fresh()->status, $review->fresh()->rating]);
        $this->assertEquals(0, $product->fresh()->rating_count);
        // The public (another customer) must not see the edited text until it is re-approved.
        $this->actingAs($this->customer())->get("/products/{$product->slug}")->assertDontSee('Đổi ý');
    }

    public function test_only_the_author_can_edit_or_delete(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());
        $review = Review::firstOrFail();
        $other = $this->customer();

        $this->actingAs($other)->put("/reviews/{$review->id}", $this->payload(['rating' => 1]))->assertForbidden();
        $this->actingAs($other)->delete("/reviews/{$review->id}")->assertForbidden();
        $this->assertSame(5, $review->fresh()->rating);

        $this->actingAs($this->owner)->delete("/reviews/{$review->id}")->assertSessionHas('status');
        $this->assertSoftDeleted($review);
    }

    public function test_deleted_review_cannot_be_reposted(): void
    {
        $product = $this->deliver();
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload());
        $this->actingAs($this->owner)->delete('/reviews/'.Review::firstOrFail()->id);

        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload())->assertSessionHasErrors('notice');
    }

    // --- display ---

    public function test_product_page_shows_summary_distribution_privacy_safe_names_and_escapes_content(): void
    {
        $product = $this->product(100000, 5);
        $buyer = User::factory()->create(['name' => 'Nguyễn Văn An']);
        Review::factory()->approved()->create(['product_id' => $product->id, 'user_id' => $buyer->id, 'rating' => 4, 'title' => '<b>x</b>', 'body' => '<script>alert(1)</script>']);
        (new ReviewService(app(AuditLogger::class)))->refreshRating($product->id);

        $this->get("/products/{$product->slug}")->assertOk()
            ->assertSee('An N.')->assertDontSee('Nguyễn Văn An')->assertDontSee($buyer->email)
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>x</b>', false)
            ->assertSee('4,0', false)->assertSee('1 đánh giá')->assertSee('"reviewCount":1', false)->assertSee('"ratingValue":4', false);
    }

    public function test_guest_and_non_buyer_see_the_right_prompt(): void
    {
        $product = $this->product(100000, 5);

        $this->get("/products/{$product->slug}")->assertSee('Đăng nhập')->assertSee('viết đánh giá nếu bạn đã mua');
        $this->actingAs($this->owner)->get("/products/{$product->slug}")->assertSee('Chỉ khách hàng đã nhận sản phẩm này');
    }

    public function test_buyer_sees_the_form_and_then_their_pending_review(): void
    {
        $product = $this->deliver();

        $this->actingAs($this->owner)->get("/products/{$product->slug}")->assertSee('Viết đánh giá')->assertSee('Gửi đánh giá');
        $this->actingAs($this->owner)->post("/products/{$product->slug}/reviews", $this->payload(['body' => 'Của tôi']));
        $this->actingAs($this->owner)->get("/products/{$product->slug}")->assertSee('Đánh giá của bạn')->assertSee('Chờ duyệt')->assertSee('Của tôi')->assertDontSee('Gửi đánh giá');
    }

    public function test_listing_cards_show_stars_for_rated_products(): void
    {
        $product = $this->product(100000, 5);
        Review::factory()->approved()->create(['product_id' => $product->id, 'rating' => 5]);
        (new ReviewService(app(AuditLogger::class)))->refreshRating($product->id);

        $this->get('/products')->assertOk()->assertSee('Đánh giá 5,0 trên 5 sao', false);
    }

    public function test_reviews_are_paginated_on_the_product_page(): void
    {
        $product = $this->product(100000, 5);
        Review::factory()->approved()->count(8)->create(['product_id' => $product->id]);

        $this->get("/products/{$product->slug}")->assertOk()->assertSee('reviews_page=2', false);
    }

    public function test_dashboard_survives_reviews_of_deleted_products(): void
    {
        $product = $this->product(100000, 5);
        Review::factory()->approved()->create(['product_id' => $product->id]);
        $product->delete();

        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee($product->name);
    }

    public function test_display_name_helper(): void
    {
        $name = fn (string $n) => (new Review)->setRelation('user', new User(['name' => $n]))->displayName();

        $this->assertSame('An N.', $name('Nguyễn Văn An'));
        $this->assertSame('Lan', $name('Lan'));
        $this->assertSame('Khách hàng', $name('   '));
        $this->assertSame('Khách hàng', (new Review)->displayName());
    }
}
