<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Actions\Client\ManageWishlist;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Repositories\CatalogRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request, CatalogRepository $catalog): View
    {
        $ids = $request->user()->wishlist?->items()->latest('id')->pluck('product_id') ?? collect();

        $products = $ids->isEmpty()
            ? collect()
            : $catalog->visible()
                ->with(['primaryImage', 'category:id,name,slug', 'brand:id,name'])
                ->withSum('inventories as stock_quantity', 'quantity')
                ->withSum('inventories as stock_reserved', 'reserved')
                ->whereIn('products.id', $ids)
                ->get()
                ->sortBy(fn (Product $p) => $ids->search($p->id))
                ->values();

        return view('client.wishlist.index', ['products' => $products]);
    }

    public function store(Request $request, Product $product, CatalogRepository $catalog, ManageWishlist $wishlist): RedirectResponse
    {
        abort_unless($catalog->visible()->whereKey($product->getKey())->exists(), 404);

        $wishlist->add($request->user(), $product);

        return back()->with('status', 'Đã thêm vào danh sách yêu thích.');
    }

    public function destroy(Request $request, Product $product, ManageWishlist $wishlist): RedirectResponse
    {
        $wishlist->remove($request->user(), $product);

        return back()->with('status', 'Đã bỏ khỏi danh sách yêu thích.');
    }
}
