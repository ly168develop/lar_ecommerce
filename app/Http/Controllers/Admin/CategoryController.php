<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\DeleteCatalogEntity;
use App\Actions\Admin\Catalog\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryTree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request, CategoryTree $tree): View
    {
        $trashed = $request->boolean('trashed');

        $categories = Category::query()
            ->when($trashed, fn ($q) => $q->onlyTrashed())
            ->withCount('products')
            ->get();

        return view('admin.categories.index', [
            'categories' => $trashed ? $categories : $tree->flatten($categories),
            'trashed' => $trashed,
        ]);
    }

    public function create(CategoryTree $tree): View
    {
        return view('admin.categories.create', ['parents' => $this->parentOptions($tree)]);
    }

    public function store(CategoryRequest $request, SaveCategory $save): RedirectResponse
    {
        $category = $save(null, $request->validated(), $request->file('image'));

        return redirect()->route('admin.categories.edit', $category)->with('status', 'Đã tạo danh mục.');
    }

    public function edit(Category $category, CategoryTree $tree): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => $this->parentOptions($tree, $category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, SaveCategory $save): RedirectResponse
    {
        $save($category, $request->validated(), $request->file('image'), $request->boolean('remove_image'));

        return back()->with('status', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->delete($category);

        return redirect()->route('admin.categories.index')->with('status', 'Đã xoá danh mục.');
    }

    public function restore(Category $category, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->restore($category);

        return redirect()->route('admin.categories.index')->with('status', 'Đã khôi phục danh mục.');
    }

    /** Selectable parents: everything except the category itself and its descendants. */
    private function parentOptions(CategoryTree $tree, ?Category $category = null)
    {
        $excluded = $category ? [$category->id, ...$tree->descendantIds($category)] : [];

        return $tree->flatten(Category::query()->whereNotIn('id', $excluded)->get());
    }
}
