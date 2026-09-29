<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoOrdersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_seed_produces_consistent_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $statuses = Order::pluck('status')->map(fn ($s) => $s->value)->unique()->sort()->values()->all();
        $this->assertGreaterThanOrEqual(20, Order::count());
        $this->assertSame(['cancelled', 'confirmed', 'delivered', 'pending', 'processing', 'refunded', 'shipping'], $statuses);

        // Every order is internally consistent.
        Order::with('items')->get()->each(function (Order $order) {
            $this->assertSame($order->subtotal, $order->items->sum('line_total'));
            $this->assertSame($order->subtotal - $order->discount_total + $order->shipping_total, $order->grand_total);
            $this->assertNotNull($order->placed_at);
            $this->assertGreaterThan(0, $order->statusHistories()->count());
        });

        // Stock never went negative and the ledger explains every quantity.
        Inventory::with('transactions')->get()->each(function (Inventory $inv) {
            $this->assertGreaterThanOrEqual(0, $inv->quantity);
            $this->assertSame($inv->quantity, (int) $inv->transactions->sum('quantity_change'));
        });
    }

    public function test_reviews_cover_every_moderation_state_and_ratings_only_count_approved(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Review::where('status', ReviewStatus::Approved->value)->count());
        $this->assertGreaterThan(0, Review::where('status', ReviewStatus::Pending->value)->count());
        $this->assertGreaterThan(0, Review::where('status', ReviewStatus::Rejected->value)->count());
        $this->assertSame(Review::count(), Review::where('is_verified_purchase', true)->count());

        Product::where('rating_count', '>', 0)->get()->each(function (Product $product) {
            $approved = Review::where('product_id', $product->id)->where('status', ReviewStatus::Approved->value);
            $this->assertSame($approved->count(), $product->rating_count);
            $this->assertEqualsWithDelta((float) $approved->avg('rating'), (float) $product->rating_avg, 0.01);
        });
    }

    public function test_only_delivered_purchases_have_reviews(): void
    {
        $this->seed(DatabaseSeeder::class);

        Review::with('orderItem.order')->get()->each(
            fn (Review $r) => $this->assertSame(OrderStatus::Delivered, $r->orderItem->order->status)
        );
    }

    public function test_running_the_seeder_again_does_not_duplicate_anything(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$orders, $reviews, $users] = [Order::count(), Review::count(), User::count()];

        $this->seed(DemoOrdersSeeder::class);

        $this->assertSame([$orders, $reviews, $users], [Order::count(), Review::count(), User::count()]);
    }
}
