<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Services\SlugGenerator;
use Illuminate\Support\Facades\DB;

class SaveProduct
{
    private const FIELDS = [
        'category_id', 'brand_id', 'name', 'slug', 'sku', 'short_description', 'description',
        'price', 'sale_price', 'cost_price', 'sale_starts_at', 'sale_ends_at',
        'status', 'is_featured', 'seo_title', 'seo_description',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SlugGenerator $slugs,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $data  `stock` (optional) is the opening quantity, honoured on create only.
     */
    public function __invoke(?Product $product, array $data, User $by): Product
    {
        return DB::transaction(function () use ($product, $data, $by): Product {
            $creating = $product === null;
            $product ??= new Product;
            $before = $creating ? [] : $this->snapshot($product);

            $product->fill(collect($data)->only(self::FIELDS)->all());
            $product->is_featured = (bool) ($data['is_featured'] ?? false);
            $product->slug = $this->slugs->unique(
                Product::class,
                ($data['slug'] ?? null) ?: ($creating ? $data['name'] : $product->slug),
                $product->id,
            );
            $product->save();

            if ($creating) {
                $this->inventory->ensure($product);

                if (($opening = (int) ($data['stock'] ?? 0)) > 0) {
                    $this->inventory->receive($product, null, $opening, 'Tồn kho ban đầu', $by);
                }

                $this->audit->record('create', $product, [], $this->snapshot($product));
            } else {
                $this->audit->recordChanges('update', $product, $before, $this->snapshot($product));
            }

            return $product;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Product $product): array
    {
        return collect($product->only(self::FIELDS))
            ->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i') : $value))
            ->all();
    }
}
