<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Client\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\OrderService;
use App\Services\ReviewService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Development demo data: a few customers, orders spread over the last 30 days in every status,
 * and reviews (approved / pending / rejected). Everything goes through the real services, so the
 * data obeys the same rules as production (stock, coupons, history, ratings).
 * Skipped when orders already exist, so re-running `db:seed` does not pile up duplicates.
 */
class DemoOrdersSeeder extends Seeder
{
    /** Pipeline of statuses to walk an order through, per final status. */
    private const PATHS = [
        'pending' => [],
        'confirmed' => [OrderStatus::Confirmed],
        'processing' => [OrderStatus::Confirmed, OrderStatus::Processing],
        'shipping' => [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping],
        'delivered' => [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping, OrderStatus::Delivered],
        'cancelled' => [OrderStatus::Cancelled],
        'refunded' => [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipping, OrderStatus::Delivered, OrderStatus::Refunded],
    ];

    private const COMMENTS = [
        [5, 'Rất hài lòng', 'Chất lượng đúng như mô tả, giao hàng nhanh.'],
        [4, 'Tốt', 'Dùng ổn, đóng gói cẩn thận.'],
        [3, 'Tạm được', 'Sản phẩm bình thường so với giá.'],
        [5, null, null],
        [2, 'Chưa như kỳ vọng', 'Màu hơi khác so với ảnh.'],
    ];

    public function run(PlaceOrder $placeOrder, CartService $carts, OrderService $orders, ReviewService $reviews): void
    {
        if (Order::exists()) {
            return;
        }

        // No real emails/queue jobs for demo data.
        Notification::fake();

        $products = Product::query()->where('status', 'active')->whereDoesntHave('variants')->get();
        if ($products->count() < 3) {
            return;
        }

        $customers = $this->customers();
        $staff = User::where('email', 'manager@example.com')->first();
        $clientRole = Role::where('slug', Role::CLIENT)->first();
        mt_srand(20260929); // reproducible demo data

        $statuses = array_keys(self::PATHS);
        $delivered = collect();

        foreach (range(1, 28) as $i) {
            $customer = $customers[$i % $customers->count()];
            $status = $statuses[$i % count($statuses)];
            $pick = $products->shuffle()->take(mt_rand(1, 3));

            foreach ($pick as $product) {
                try {
                    $carts->add($customer, $product, null, mt_rand(1, 3));
                } catch (\Throwable) {
                    continue; // out of stock: try the next product
                }
            }

            try {
                $address = $customer->addresses()->first();
                $order = $placeOrder(
                    $customer,
                    $address->only(['recipient_name', 'phone', 'line1', 'line2', 'ward', 'district', 'city', 'province', 'postal_code']),
                    ['name' => $customer->name, 'email' => $customer->email, 'phone' => $address->phone],
                    null,
                    PaymentMethod::Cod,
                );
            } catch (\Throwable) {
                continue; // empty cart / stock ran out
            }

            foreach (self::PATHS[$status] as $step) {
                $orders->transition($order, $step, $staff, 'Dữ liệu mẫu');
            }

            $placedAt = now()->subDays(mt_rand(0, 29))->subMinutes(mt_rand(0, 600));
            Order::whereKey($order->id)->update(['placed_at' => $placedAt, 'created_at' => $placedAt]);

            if (in_array($status, ['delivered'], true)) {
                $delivered->push($order->fresh('items'));
            }
        }

        // Customers who really received something review it (each product once per customer).
        foreach ($delivered as $n => $order) {
            $item = $order->items->first(fn ($i) => $i->product_id !== null);
            $product = $item ? Product::find($item->product_id) : null;
            if (! $product || ! $order->user || ! $reviews->canReview($order->user, $product)) {
                continue;
            }

            [$rating, $title, $body] = self::COMMENTS[$n % count(self::COMMENTS)];

            try {
                $review = $reviews->create($order->user, $product, ['rating' => $rating, 'title' => $title, 'body' => $body]);
            } catch (\Throwable) {
                continue; // this customer already reviewed the product
            }

            // Leave a few in each moderation state so the admin queue is not empty.
            match ($n % 4) {
                0, 1 => $reviews->moderate($review, ReviewStatus::Approved, $staff),
                2 => $reviews->moderate($review, ReviewStatus::Rejected, $staff),
                default => null, // stays pending
            };
        }

        unset($clientRole);
    }

    /** @return Collection<int, User> */
    private function customers(): Collection
    {
        $role = Role::where('slug', Role::CLIENT)->firstOrFail();
        $people = [
            ['Nguyễn Văn An', 'an.nguyen@example.com', 'Quận 1'],
            ['Trần Thị Bích', 'bich.tran@example.com', 'Quận 3'],
            ['Lê Minh Cường', 'cuong.le@example.com', 'Quận Bình Thạnh'],
            ['Phạm Thu Dung', 'dung.pham@example.com', 'Quận Tân Bình'],
            ['Hoàng Gia Huy', 'huy.hoang@example.com', 'TP. Thủ Đức'],
        ];

        return collect($people)->map(function (array $p, int $i) use ($role): User {
            $user = User::firstOrCreate(
                ['email' => $p[1]],
                ['name' => $p[0], 'password' => 'password', 'phone' => '09012345'.str_pad((string) ($i + 10), 2, '0', STR_PAD_LEFT), 'status' => 'active'],
            );
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->roles()->syncWithoutDetaching([$role->id]);

            if (! $user->addresses()->exists()) {
                $user->addresses()->create([
                    'recipient_name' => $p[0], 'phone' => $user->phone, 'line1' => (10 + $i * 7).' Nguyễn Trãi', 'district' => $p[2],
                    'city' => 'TP. Hồ Chí Minh', 'country' => 'VN', 'is_default' => true,
                ]);
            }

            return $user;
        });
    }
}
