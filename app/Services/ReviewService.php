<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reviews: who may write one, moderation, and keeping products.rating_avg/rating_count in step
 * (those columns are never mass-assignable — only this class writes them).
 */
class ReviewService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** The delivered order line that entitles the user to review the product (verified purchase). */
    public function purchase(User $user, Product $product): ?OrderItem
    {
        return OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::Delivered->value))
            ->orderBy('id')
            ->first();
    }

    public function canReview(User $user, Product $product): bool
    {
        return $this->purchase($user, $product) !== null;
    }

    /**
     * @param  array{rating: int, title?: ?string, body?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function create(User $user, Product $product, array $data): Review
    {
        $purchase = $this->purchase($user, $product);

        if ($purchase === null) {
            throw ValidationException::withMessages(['notice' => 'Bạn chỉ có thể đánh giá sản phẩm sau khi đã nhận hàng.']);
        }

        if (Review::withTrashed()->where('user_id', $user->id)->where('product_id', $product->id)->exists()) {
            throw ValidationException::withMessages(['notice' => 'Bạn đã đánh giá sản phẩm này rồi. Hãy chỉnh sửa đánh giá hiện có.']);
        }

        return DB::transaction(function () use ($user, $product, $data, $purchase): Review {
            $review = new Review($data + ['title' => null, 'body' => null]);
            $review->product_id = $product->id;
            $review->user_id = $user->id;
            $review->order_item_id = $purchase->id;
            // Moderation state and the verified flag are decided here, never by the request.
            $review->forceFill(['status' => ReviewStatus::Pending, 'is_verified_purchase' => true])->save();

            $this->audit->record('create', $review, [], ['rating' => $review->rating, 'status' => 'pending']);

            return $review;
        });
    }

    /** Editing sends the review back to moderation, so an approved review cannot be swapped for spam. */
    public function update(Review $review, array $data): Review
    {
        return DB::transaction(function () use ($review, $data): Review {
            $before = ['rating' => $review->rating, 'status' => $review->status->value];
            $review->fill($data);
            $review->forceFill(['status' => ReviewStatus::Pending])->save();

            $this->refreshRating($review->product_id);
            $this->audit->record('update', $review, $before, ['rating' => $review->rating, 'status' => 'pending']);

            return $review;
        });
    }

    public function moderate(Review $review, ReviewStatus $status, User $by): Review
    {
        if ($status === ReviewStatus::Pending) {
            throw ValidationException::withMessages(['notice' => 'Trạng thái không hợp lệ.']);
        }

        return DB::transaction(function () use ($review, $status): Review {
            $old = $review->status;
            $review->forceFill(['status' => $status])->save();

            $this->refreshRating($review->product_id);
            $this->audit->record('moderate', $review, ['status' => $old->value], ['status' => $status->value]);

            return $review;
        });
    }

    public function delete(Review $review): void
    {
        DB::transaction(function () use ($review): void {
            $this->audit->record('delete', $review, ['status' => $review->status->value, 'rating' => $review->rating]);
            $review->delete();
            $this->refreshRating($review->product_id);
        });
    }

    /** Recompute the denormalised rating from approved, non-deleted reviews. */
    public function refreshRating(int $productId): void
    {
        $stats = Review::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
            ->toBase()
            ->first();

        Product::withTrashed()->whereKey($productId)->update([
            'rating_count' => (int) $stats->total,
            'rating_avg' => round((float) $stats->average, 2),
        ]);
    }

    /**
     * Star histogram of approved reviews: [5 => n, 4 => n, ...].
     *
     * @return array<int, int>
     */
    public function distribution(Product $product): array
    {
        $counts = Review::query()
            ->where('product_id', $product->id)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect(range(5, 1))->mapWithKeys(fn (int $star) => [$star => (int) ($counts[$star] ?? 0)])->all();
    }
}
