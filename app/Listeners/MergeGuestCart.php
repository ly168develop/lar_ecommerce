<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;

/** Fires on login and registration; the guest cart id survives the session regeneration. */
class MergeGuestCart
{
    public function __construct(private readonly CartService $carts) {}

    public function handle(Login $event): void
    {
        $this->carts->mergeGuestCart($event->user);
    }
}
