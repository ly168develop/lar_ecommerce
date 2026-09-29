<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'type' => CouponType::Percent,
            'value' => 10,
            'min_order_total' => 0,
            'is_active' => true,
        ];
    }

    public function fixed(int $amount): static
    {
        return $this->state(['type' => CouponType::Fixed, 'value' => $amount]);
    }

    public function percent(int $percent): static
    {
        return $this->state(['type' => CouponType::Percent, 'value' => $percent]);
    }
}
