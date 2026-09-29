<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\ManageProductVariants;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;

class ProductVariantController extends Controller
{
    public function store(ProductVariantRequest $request, Product $product, ManageProductVariants $variants): RedirectResponse
    {
        $variants->create($product, $request->validated('variant'), $request->user());

        return back()->with('status', 'Đã thêm biến thể.');
    }

    public function update(ProductVariantRequest $request, Product $product, ProductVariant $variant, ManageProductVariants $variants): RedirectResponse
    {
        $variants->update($variant, $request->validated('variant'));

        return back()->with('status', 'Đã cập nhật biến thể.');
    }

    public function destroy(Product $product, ProductVariant $variant, ManageProductVariants $variants): RedirectResponse
    {
        $variants->delete($product, $variant);

        return back()->with('status', 'Đã xoá biến thể.');
    }
}
