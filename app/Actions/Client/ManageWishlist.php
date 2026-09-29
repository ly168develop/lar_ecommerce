<?php

declare(strict_types=1);

namespace App\Actions\Client;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Support\Facades\DB;

class ManageWishlist
{
    public function add(User $user, Product $product): void
    {
        DB::transaction(function () use ($user, $product): void {
            $wishlist = Wishlist::firstOrCreate(['user_id' => $user->id]);
            $wishlist->items()->firstOrCreate(['product_id' => $product->id]);
        });
    }

    public function remove(User $user, Product $product): void
    {
        Wishlist::where('user_id', $user->id)->first()?->items()->where('product_id', $product->id)->delete();
    }
}
