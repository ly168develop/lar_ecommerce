<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CouponType;
use App\Helpers\Money;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public static function normalise(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function find(string $code): ?Coupon
    {
        return Coupon::where('code', self::normalise($code))->first();
    }

    /**
     * @throws ValidationException with a customer-facing message under `coupon`
     */
    public function assertUsable(Coupon $coupon, int $subtotal, ?User $user): void
    {
        $now = now();

        $error = match (true) {
            ! $coupon->is_active => 'Mã giảm giá không còn hiệu lực.',
            $coupon->starts_at !== null && $coupon->starts_at->gt($now) => 'Mã giảm giá chưa đến thời gian sử dụng.',
            $coupon->ends_at !== null && $coupon->ends_at->lt($now) => 'Mã giảm giá đã hết hạn.',
            $coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit => 'Mã giảm giá đã hết lượt sử dụng.',
            $subtotal < $coupon->min_order_total => 'Đơn hàng chưa đạt giá trị tối thiểu '.Money::format($coupon->min_order_total).' để dùng mã này.',
            $this->userLimitReached($coupon, $user) => 'Bạn đã dùng hết số lần được áp dụng mã này.',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['coupon' => $error]);
        }
    }

    /** Discount in VND for a subtotal; never more than the subtotal itself. */
    public function discountFor(Coupon $coupon, int $subtotal): int
    {
        $discount = match ($coupon->type) {
            CouponType::Percent => intdiv($subtotal * min(100, $coupon->value), 100),
            CouponType::Fixed => $coupon->value,
        };

        if ($coupon->max_discount !== null) {
            $discount = min($discount, $coupon->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    private function userLimitReached(Coupon $coupon, ?User $user): bool
    {
        if ($coupon->per_user_limit === null || $user === null) {
            return false;
        }

        return CouponUsage::where('coupon_id', $coupon->id)->where('user_id', $user->id)->count() >= $coupon->per_user_limit;
    }
}
