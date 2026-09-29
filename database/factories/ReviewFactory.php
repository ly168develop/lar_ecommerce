<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'user_id' => User::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
        ];
    }

    public function configure(): static
    {
        // status / is_verified_purchase are intentionally not mass-assignable.
        return $this->afterMaking(fn (Review $r) => $r->forceFill(['status' => ReviewStatus::Pending, 'is_verified_purchase' => false]));
    }

    public function approved(): static
    {
        return $this->afterMaking(fn (Review $r) => $r->forceFill(['status' => ReviewStatus::Approved]));
    }

    public function rejected(): static
    {
        return $this->afterMaking(fn (Review $r) => $r->forceFill(['status' => ReviewStatus::Rejected]));
    }
}
