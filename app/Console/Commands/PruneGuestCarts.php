<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('carts:prune')]
#[Description('Delete guest carts that have been idle for longer than shop.cart.guest_cart_days')]
class PruneGuestCarts extends Command
{
    public function handle(): int
    {
        $deleted = Cart::query()
            ->whereNull('user_id')
            ->where('updated_at', '<', now()->subDays((int) config('shop.cart.guest_cart_days')))
            ->delete();

        $this->info("Pruned {$deleted} guest cart(s).");

        return self::SUCCESS;
    }
}
