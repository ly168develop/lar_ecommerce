<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;

/**
 * Staff abilities (`orders.*` permissions) are granted by Gate::before;
 * these methods decide what a customer may do with their own orders.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->status === OrderStatus::Pending
            && $order->payment_status === PaymentStatus::Unpaid;
    }
}
