<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\PriceCalculator;
use Database\Seeders\UserSeeder;
use Tests\Feature\Payment\PaymentTestCase;

abstract class OrderTestCase extends PaymentTestCase
{
    protected User $admin;

    protected User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UserSeeder::class);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
        $this->configureBank();
    }

    /** Place a real order through the checkout flow. */
    protected function placeOrder(?User $user = null, ?Product $product = null, int $qty = 2, string $method = 'cod', array $extra = []): Order
    {
        $user ??= $this->owner;
        $product ??= $this->product(100000, 20);

        $this->actingAs($user)->post('/cart/items', ['product_id' => $product->id, 'quantity' => $qty]);
        $summary = app(PriceCalculator::class)->summarize(Cart::where('user_id', $user->id)->firstOrFail(), $user);
        $this->actingAs($user)->post('/checkout', $this->checkoutPayload($summary->total, ['payment_method' => $method] + $extra))->assertSessionHasNoErrors()->assertRedirect();

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }
}
