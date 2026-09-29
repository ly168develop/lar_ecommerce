<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository
{
    /**
     * Admin listing.
     *
     * @param  array{q?: string|null, category_id?: int|string|null, brand_id?: int|string|null, status?: string|null, trashed?: bool|null}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateForAdmin(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category:id,name', 'brand:id,name', 'primaryImage'])
            ->withSum('inventories as stock_quantity', 'quantity')
            ->withSum('inventories as stock_reserved', 'reserved')
            ->when($filters['trashed'] ?? false, fn ($q) => $q->onlyTrashed())
            ->when($filters['q'] ?? null, function ($q, string $term) {
                $term = addcslashes($term, '%_\\');
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"));
            })
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['brand_id'] ?? null, fn ($q, $id) => $q->where('brand_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
