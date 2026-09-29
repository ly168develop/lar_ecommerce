<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Repositories\CatalogRepository;
use App\Services\CategoryTree;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, CatalogRepository $catalog, CategoryTree $tree): View
    {
        return $this->listing($request, $catalog, $tree, null);
    }

    public function category(Request $request, Category $category, CatalogRepository $catalog, CategoryTree $tree): View
    {
        abort_unless($category->status->value === 'active', 404);

        return $this->listing($request, $catalog, $tree, $category);
    }

    public function show(Product $product, CatalogRepository $catalog, ReviewService $reviewService): View
    {
        $public = $catalog->visible()->whereKey($product->getKey())->exists();
        // Staff who manage products may look at a product that is not public yet (draft / archived / hidden category).
        $preview = ! $public && auth()->user()?->can('admin.access') && auth()->user()->can('products.view');
        abort_unless($public || $preview, 404);

        $product->load([
            'images', 'category', 'brand',
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            'variants.inventory', 'inventories',
        ]);
        abort_if($product->category === null, 404); // its category was deleted: nothing sensible to show
        $product->loadSum('inventories as stock_quantity', 'quantity');
        $product->loadSum('inventories as stock_reserved', 'reserved');

        return view('client.products.show', [
            'product' => $product,
            'preview' => $preview,
            'related' => $catalog->related($product),
            'trail' => [...$product->category->ancestors()->all(), $product->category],
            'inWishlist' => (bool) $product->wishlistedBy(auth()->user()),
            'reviews' => $product->reviews()->where('status', ReviewStatus::Approved->value)->with('user:id,name')
                ->latest('id')->paginate(6, pageName: 'reviews_page')->fragment('reviews'),
            'distribution' => $reviewService->distribution($product),
            'myReview' => auth()->user() ? Review::where('user_id', auth()->id())->where('product_id', $product->id)->first() : null,
            'canReview' => auth()->user() !== null && $reviewService->canReview(auth()->user(), $product),
        ]);
    }

    private function listing(Request $request, CatalogRepository $catalog, CategoryTree $tree, ?Category $category): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand_id' => ['nullable', 'integer'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(CatalogRepository::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $filters['in_stock'] = $request->boolean('in_stock');

        $products = $catalog->paginate($filters, $category);

        return view('client.products.index', [
            'products' => $products,
            'filters' => $filters,
            'category' => $category,
            'trail' => $category ? [...$category->ancestors()->all(), $category] : [],
            'children' => $category ? Category::active()->where('parent_id', $category->id)->orderBy('sort_order')->get() : collect(),
            'brands' => Brand::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'sorts' => CatalogRepository::SORTS,
            'wishlisted' => $this->wishlistedIds($products->getCollection()),
        ]);
    }

    /** @return list<int> */
    private function wishlistedIds($products): array
    {
        $user = auth()->user();

        return $user?->wishlist
            ? $user->wishlist->items()->whereIn('product_id', $products->pluck('id'))->pluck('product_id')->all()
            : [];
    }
}
