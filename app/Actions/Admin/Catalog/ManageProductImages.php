<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\AuditLogger;
use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageProductImages
{
    public function __construct(
        private readonly ImageUploadService $uploads,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<UploadedFile>  $files
     */
    public function add(Product $product, array $files): void
    {
        $max = (int) config('shop.image.max_per_product');

        if ($product->images()->count() + count($files) > $max) {
            throw ValidationException::withMessages(['notice' => "Mỗi sản phẩm tối đa {$max} ảnh."]);
        }

        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->uploads->store($file, 'products');
            }

            DB::transaction(function () use ($product, $stored): void {
                $hasPrimary = $product->images()->where('is_primary', true)->exists();
                $order = (int) $product->images()->max('sort_order');

                foreach ($stored as $i => $path) {
                    $product->images()->create([
                        'path' => $path,
                        'alt' => $product->name,
                        'sort_order' => ++$order,
                        'is_primary' => ! $hasPrimary && $i === 0,
                    ]);
                }

                $this->audit->record('image_add', $product, [], ['images' => $stored]);
            });
        } catch (\Throwable $e) {
            foreach ($stored as $path) {
                $this->uploads->delete($path);
            }
            throw $e;
        }
    }

    public function setPrimary(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image): void {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
            $this->audit->record('image_primary', $product, [], ['image_id' => $image->id]);
        });
    }

    public function remove(Product $product, ProductImage $image): void
    {
        DB::transaction(function () use ($product, $image): void {
            $wasPrimary = $image->is_primary;
            $path = $image->path;
            $image->delete();

            if ($wasPrimary) {
                $product->images()->first()?->update(['is_primary' => true]);
            }

            $this->audit->record('image_remove', $product, ['path' => $path]);

            DB::afterCommit(fn () => $this->uploads->delete($path));
        });
    }
}
