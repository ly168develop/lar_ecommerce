<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CategoryTree
{
    /**
     * Flatten categories depth-first, each item carrying `depth` (1-based).
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    public function flatten(Collection $categories): Collection
    {
        $byParent = $categories->groupBy(fn (Category $c) => $c->parent_id ?? 0);
        $known = $categories->pluck('id')->flip();
        $out = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, $out): void {
            foreach ($byParent->get($parentId, collect())->sortBy([['sort_order', 'asc'], ['name', 'asc']]) as $category) {
                $category->setAttribute('depth', $depth);
                $out->push($category);
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 1);

        // Orphans (parent missing from the set, e.g. filtered/trashed parent) are appended at the root level.
        foreach ($categories as $category) {
            if ($category->parent_id && ! $known->has($category->parent_id) && ! $out->contains('id', $category->id)) {
                $category->setAttribute('depth', 1);
                $out->push($category);
                $walk($category->id, 2);
            }
        }

        return $out;
    }

    /** Depth of a category (root = 1). */
    public function depthOf(Category $category): int
    {
        $depth = 1;
        $seen = [$category->id];

        while ($category->parent_id && ! in_array($category->parent_id, $seen, true)) {
            $seen[] = $category->parent_id;
            $category = Category::withTrashed()->find($category->parent_id);
            if (! $category) {
                break;
            }
            $depth++;
        }

        return $depth;
    }

    /** Levels in the subtree rooted at $category (a leaf = 1). */
    public function heightOf(Category $category): int
    {
        $children = Category::where('parent_id', $category->id)->get();

        return 1 + ($children->isEmpty() ? 0 : $children->map(fn (Category $c) => $this->heightOf($c))->max());
    }

    /** @return list<int> */
    public function descendantIds(Category $category): array
    {
        $ids = [];
        $frontier = [$category->id];

        while ($frontier !== []) {
            $frontier = Category::withTrashed()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }

    /**
     * @throws ValidationException when the move would create a cycle or exceed the max depth
     */
    public function assertValidParent(?Category $category, ?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = Category::findOrFail($parentId);

        if ($category && ($parent->is($category) || in_array($parent->id, $this->descendantIds($category), true))) {
            throw ValidationException::withMessages(['parent_id' => 'Danh mục cha không hợp lệ (trùng chính nó hoặc danh mục con).']);
        }

        $max = (int) config('shop.category_max_depth');
        $height = $category ? $this->heightOf($category) : 1;

        if ($this->depthOf($parent) + $height > $max) {
            throw ValidationException::withMessages(['parent_id' => "Danh mục chỉ được lồng tối đa {$max} cấp."]);
        }
    }
}
