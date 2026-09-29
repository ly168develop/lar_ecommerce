<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description', 'description', 'price', 'sale_price', 'cost_price', 'sale_starts_at', 'sale_ends_at', 'status', 'is_featured', 'has_variants', 'seo_title', 'seo_description'])]
class Product extends Model
{
    use HasFactory, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'has_variants' => false, 'is_featured' => false];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sale_price' => 'integer',
            'cost_price' => 'integer',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'has_variants' => 'boolean',
            'rating_avg' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        // Not ofMany(): its eager-loading subqueries are not restricted to the requested products and scan the whole
        // images table. A product has at most a handful of images, so loading them ordered and taking the first is cheaper.
        return $this->hasOne(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function wishlistedBy(?User $user): bool
    {
        return $user !== null
            && WishlistItem::query()
                ->where('product_id', $this->id)
                ->whereHas('wishlist', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
    }

    public function isOnSale(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->sale_price !== null
            && $this->sale_price < $this->price
            && ($this->sale_starts_at === null || $this->sale_starts_at->lte($at))
            && ($this->sale_ends_at === null || $this->sale_ends_at->gte($at));
    }

    /** Price a customer pays right now (server-side source of truth). */
    public function currentPrice(?CarbonInterface $at = null): int
    {
        return $this->isOnSale($at) ? $this->sale_price : $this->price;
    }

    /** Sum of available stock across all sellable units; needs the `stock_quantity`/`stock_reserved` aggregates when preloaded. */
    public function availableStock(): int
    {
        $quantity = $this->stock_quantity ?? $this->inventories()->sum('quantity');
        $reserved = $this->stock_reserved ?? $this->inventories()->sum('reserved');

        return max(0, (int) $quantity - (int) $reserved);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** @return HasMany<Inventory, $this> */
    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
