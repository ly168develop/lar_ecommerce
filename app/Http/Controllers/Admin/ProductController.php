<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\DeleteCatalogEntity;
use App\Actions\Admin\Catalog\SaveProduct;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Repositories\ProductRepository;
use App\Services\CategoryTree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, ProductRepository $products, CategoryTree $tree): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', array_column(ProductStatus::cases(), 'value'))],
        ]) + ['trashed' => $request->boolean('trashed')];

        return view('admin.products.index', [
            'products' => $products->paginateForAdmin($filters),
            'categories' => $tree->flatten(Category::all()),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(CategoryTree $tree): View
    {
        return view('admin.products.create', $this->formData($tree));
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $product = $save(null, $request->validated(), $request->user());

        return redirect()->route('admin.products.edit', $product)->with('status', 'Đã tạo sản phẩm. Hãy thêm ảnh và biến thể nếu cần.');
    }

    public function edit(Product $product, CategoryTree $tree): View
    {
        $product->load(['images', 'variants.inventory', 'inventories']);

        return view('admin.products.edit', ['product' => $product] + $this->formData($tree));
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save($product, $request->validated(), $request->user());

        return back()->with('status', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->delete($product);

        return redirect()->route('admin.products.index')->with('status', 'Đã xoá sản phẩm.');
    }

    public function restore(Product $product, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->restore($product);

        return redirect()->route('admin.products.index')->with('status', 'Đã khôi phục sản phẩm.');
    }

    /** @return array<string, mixed> */
    private function formData(CategoryTree $tree): array
    {
        return [
            'categories' => $tree->flatten(Category::all()),
            'brands' => Brand::orderBy('name')->get(['id', 'name']),
        ];
    }
}
