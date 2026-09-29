<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Support\VariantOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageProductVariants
{
    private const FIELDS = ['sku', 'name', 'options', 'price', 'sale_price', 'is_active'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * @param  array<string, mixed>  $data  `options_text` is parsed; `stock` is the opening quantity.
     */
    public function create(Product $product, array $data, User $by): ProductVariant
    {
        return DB::transaction(function () use ($product, $data, $by): ProductVariant {
            if (! $product->has_variants && $product->inventories()->where('variant_id', null)->where('quantity', '>', 0)->exists()) {
                throw ValidationException::withMessages([
                    'notice' => 'Hãy đưa tồn kho của sản phẩm về 0 trước khi thêm biến thể (tồn kho được quản lý theo từng biến thể).',
                ]);
            }

            $variant = $product->variants()->create($this->attributes($data));
            $product->update(['has_variants' => true]);

            $this->inventory->ensure($product, $variant);
            if (($opening = (int) ($data['stock'] ?? 0)) > 0) {
                $this->inventory->receive($product, $variant, $opening, 'Tồn kho ban đầu', $by);
            }

            $this->audit->record('create', $variant, [], $variant->only(self::FIELDS));

            return $variant;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data): ProductVariant {
            $before = $variant->only(self::FIELDS);
            $variant->update($this->attributes($data));
            $this->audit->recordChanges('update', $variant, $before, $variant->only(self::FIELDS));

            return $variant;
        });
    }

    public function delete(Product $product, ProductVariant $variant): void
    {
        DB::transaction(function () use ($product, $variant): void {
            $this->audit->record('delete', $variant, $variant->only(self::FIELDS));
            $variant->delete();

            if (! $product->variants()->exists()) {
                $product->update(['has_variants' => false]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'sku' => $data['sku'],
            'name' => $data['name'],
            'options' => VariantOptions::parse($data['options_text'] ?? null) ?: null,
            'price' => $data['price'] ?? null,
            'sale_price' => $data['sale_price'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
