<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Category;
use App\Services\AuditLogger;
use App\Services\CategoryTree;
use App\Services\ImageUploadService;
use App\Services\SlugGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaveCategory
{
    private const FIELDS = ['parent_id', 'name', 'slug', 'description', 'status', 'sort_order', 'seo_title', 'seo_description'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CategoryTree $tree,
        private readonly SlugGenerator $slugs,
        private readonly ImageUploadService $images,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(?Category $category, array $data, ?UploadedFile $image = null, bool $removeImage = false): Category
    {
        $this->tree->assertValidParent($category, $data['parent_id'] ?? null);

        $newImage = $image ? $this->images->store($image, 'categories', thumbnail: false) : null;
        $oldImage = $category?->image;

        try {
            $saved = DB::transaction(function () use ($category, $data, $newImage, $removeImage): Category {
                $creating = $category === null;
                $category ??= new Category;
                $before = $creating ? [] : $category->only(self::FIELDS);

                $category->fill(collect($data)->only(self::FIELDS)->all());
                $category->slug = $this->slugs->unique(
                    Category::class,
                    ($data['slug'] ?? null) ?: ($creating ? $data['name'] : $category->slug),
                    $category->id,
                );
                $category->sort_order ??= 0;

                if ($newImage) {
                    $category->image = $newImage;
                } elseif ($removeImage) {
                    $category->image = null;
                }

                $category->save();

                $creating
                    ? $this->audit->record('create', $category, [], $category->only(self::FIELDS))
                    : $this->audit->recordChanges('update', $category, $before, $category->only(self::FIELDS));

                return $category;
            });
        } catch (\Throwable $e) {
            $this->images->delete($newImage);
            throw $e;
        }

        if ($oldImage && $oldImage !== $saved->image) {
            $this->images->delete($oldImage);
        }

        return $saved;
    }
}
