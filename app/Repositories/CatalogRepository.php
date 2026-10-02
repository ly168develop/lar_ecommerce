<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryTree;
use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Read side of the storefront: which products a visitor may see, and how they are
 * searched / filtered / sorted. Nothing here is used by the admin area.
 */
class CatalogRepository
{
    public const SORTS = [
        'newest' => 'Mới nhất',
        'price_asc' => 'Giá tăng dần',
        'price_desc' => 'Giá giảm dần',
        'name' => 'Tên A–Z',
    ];

    public function __construct(private readonly CategoryTree $tree) {}

    /**
     * Products visible to customers: active, in an active (non-deleted) category.
     *
     * @return Builder<Product>
     */
    public function visible(): Builder
    {
        // A plain IN list on the (tiny, cached) set of active categories. `whereHas('category')` was turned into a
        // semi-join by MySQL that sorted every matching product before applying LIMIT (~200 ms at 20k products).
        $categoryIds = CatalogCache::remember('active-category-ids', 600, fn () => Category::active()->pluck('id')->all());

        return Product::query()
            ->where('products.status', ProductStatus::Active->value)
            ->whereIn('products.category_id', $categoryIds);
    }

    /**
     * @param  array{q?: string|null, brand_id?: int|string|null, min_price?: int|string|null, max_price?: int|string|null, in_stock?: bool|null, sort?: string|null}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(array $filters, ?Category $category = null, int $perPage = 12): LengthAwarePaginator
    {
        [$priceSql, $priceBindings] = $this->currentPriceSql();

        // select() must come before listing(): withSum() adds its aggregate columns and a later select() would drop them.
        $query = $this->listing(
            $this->visible()->select('products.*')->selectRaw("({$priceSql}) as current_price", $priceBindings)
        );

        if ($category) {
            $query->whereIn('products.category_id', [$category->id, ...$this->tree->descendantIds($category)]);
        }

        $this->applySearch($query, (string) ($filters['q'] ?? ''));

        $query
            ->when($filters['brand_id'] ?? null, fn (Builder $q, $id) => $q->where('products.brand_id', $id))
            ->when(($filters['min_price'] ?? '') !== '' && isset($filters['min_price']), fn (Builder $q) => $q->whereRaw("({$priceSql}) >= ?", [...$priceBindings, (int) $filters['min_price']]))
            ->when(($filters['max_price'] ?? '') !== '' && isset($filters['max_price']), fn (Builder $q) => $q->whereRaw("({$priceSql}) <= ?", [...$priceBindings, (int) $filters['max_price']]))
            ->when($filters['in_stock'] ?? false, fn (Builder $q) => $q->whereHas('inventories', fn (Builder $i) => $i->whereRaw('quantity - reserved > 0')));

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('current_price')->orderByDesc('products.id'),
            'price_desc' => $query->orderByDesc('current_price')->orderByDesc('products.id'),
            'name' => $query->orderBy('products.name'),
            default => $query->orderByDesc('products.id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return Collection<int, Product> */
    public function featured(int $limit = 8, bool $compact = false): Collection
    {
        return $this->listing($this->visible(), $compact)->where('is_featured', true)->latest('products.id')->limit($limit)->get();
    }

    /** @return Collection<int, Product> */
    public function latest(int $limit = 8): Collection
    {
        return $this->listing($this->visible())->latest('products.id')->limit($limit)->get();
    }

    /** @return Collection<int, Product> */
    public function onSale(int $limit = 4, bool $compact = false): Collection
    {
        return $this->listing($this->visible(), $compact)
            ->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')
            ->where(fn (Builder $q) => $q->whereNull('sale_starts_at')->orWhere('sale_starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('sale_ends_at')->orWhere('sale_ends_at', '>=', now()))
            ->latest('products.id')->limit($limit)->get();
    }

    /**
     * Most units sold on valid (not cancelled / refunded) orders. Topped up with the newest
     * products so the block is never empty on a shop that has few orders.
     *
     * @return Collection<int, Product>
     */
    public function bestSellers(int $limit = 5, bool $compact = false): Collection
    {
        $ranked = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->orderByRaw('SUM(order_items.quantity) DESC')
            ->limit($limit * 3)
            ->pluck('order_items.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $best = $ranked === []
            ? new Collection
            : $this->listing($this->visible(), $compact)->whereIn('products.id', $ranked)->get()
                ->sortBy(fn (Product $p) => array_search($p->id, $ranked, true))->take($limit)->values();

        if ($best->count() < $limit) {
            $fill = $this->listing($this->visible(), $compact)->whereNotIn('products.id', $best->modelKeys())
                ->latest('products.id')->limit($limit - $best->count())->get();
            $best = $best->concat($fill)->values();
        }

        return new Collection($best->all());
    }

    /** @return Collection<int, Product> */
    public function related(Product $product, int $limit = 4): Collection
    {
        return $this->listing($this->visible())
            ->where('products.category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->latest('products.id')->limit($limit)->get();
    }

    /**
     * Eager loads + stock aggregates every product card needs.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function listing(Builder $query, bool $compact = false): Builder
    {
        // Compact tiles (home page) only show image, name and price, so skip category and brand.
        return $query
            ->with($compact ? ['primaryImage'] : ['primaryImage', 'category:id,name,slug', 'brand:id,name'])
            ->withSum('inventories as stock_quantity', 'quantity')
            ->withSum('inventories as stock_reserved', 'reserved');
    }

    /**
     * Accent-insensitive (utf8mb4_unicode_ci) match of every word in name, short description or SKU.
     *
     * @param  Builder<Product>  $query
     */
    private function applySearch(Builder $query, string $term): void
    {
        $words = preg_split('/\s+/u', trim((string) preg_replace('/[^\p{L}\p{N}\s.-]/u', ' ', $term)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        // A query made only of symbols has nothing searchable: match nothing rather than everything.
        if ($words === [] && trim($term) !== '') {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach (array_slice($words, 0, 6) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('products.name', 'like', $like)
                ->orWhere('products.short_description', 'like', $like)
                ->orWhere('products.sku', 'like', $like));
        }
    }

    /**
     * SQL twin of Product::currentPrice(); the clock is bound from PHP so it
     * matches the app timezone the sale window was stored in.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function currentPriceSql(): array
    {
        $now = now()->toDateTimeString();

        return [
            'CASE WHEN products.sale_price IS NOT NULL AND products.sale_price < products.price'
            .' AND (products.sale_starts_at IS NULL OR products.sale_starts_at <= ?)'
            .' AND (products.sale_ends_at IS NULL OR products.sale_ends_at >= ?)'
            .' THEN products.sale_price ELSE products.price END',
            [$now, $now],
        ];
    }
}
