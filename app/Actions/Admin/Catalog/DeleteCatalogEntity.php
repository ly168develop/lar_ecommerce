<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Soft-delete / restore for categories, brands and products with the
 * referential rules the storefront relies on.
 */
class DeleteCatalogEntity
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function delete(Model $entity): void
    {
        match (true) {
            $entity instanceof Category => $this->assertCategoryDeletable($entity),
            $entity instanceof Brand => $this->assertBrandDeletable($entity),
            default => null,
        };

        DB::transaction(function () use ($entity): void {
            $this->audit->record('delete', $entity, $entity->only(['name', 'slug']));
            $entity->delete();
        });
    }

    public function restore(Model $entity): void
    {
        DB::transaction(function () use ($entity): void {
            // A category whose parent is still in the trash returns to the root.
            if ($entity instanceof Category && $entity->parent_id && Category::onlyTrashed()->whereKey($entity->parent_id)->exists()) {
                $entity->parent_id = null;
            }

            $entity->restore();
            $this->audit->record('restore', $entity, [], $entity->only(['name', 'slug']));
        });
    }

    private function assertCategoryDeletable(Category $category): void
    {
        if ($category->children()->exists()) {
            throw ValidationException::withMessages(['notice' => 'Không thể xoá danh mục còn danh mục con.']);
        }

        if ($category->products()->exists()) {
            throw ValidationException::withMessages(['notice' => 'Không thể xoá danh mục còn sản phẩm.']);
        }
    }

    private function assertBrandDeletable(Brand $brand): void
    {
        if (Product::where('brand_id', $brand->id)->exists()) {
            throw ValidationException::withMessages(['notice' => 'Không thể xoá thương hiệu còn sản phẩm.']);
        }
    }
}
