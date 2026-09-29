<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\ManageProductImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImagesRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductImageController extends Controller
{
    public function store(ProductImagesRequest $request, Product $product, ManageProductImages $images): RedirectResponse
    {
        $images->add($product, $request->file('images'));

        return back()->with('status', 'Đã tải ảnh lên.');
    }

    public function primary(Product $product, ProductImage $image, ManageProductImages $images): RedirectResponse
    {
        $images->setPrimary($product, $image);

        return back()->with('status', 'Đã đặt ảnh đại diện.');
    }

    public function move(Request $request, Product $product, ProductImage $image, ManageProductImages $images): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $images->move($product, $image, $direction);

        return back()->with('status', 'Đã đổi thứ tự ảnh.');
    }

    public function update(Request $request, Product $product, ProductImage $image, ManageProductImages $images): RedirectResponse
    {
        $alt = $request->validate(['alt' => ['nullable', 'string', 'max:255']])['alt'] ?? null;
        $images->setAlt($product, $image, $alt);

        return back()->with('status', 'Đã cập nhật mô tả ảnh.');
    }

    public function destroy(Product $product, ProductImage $image, ManageProductImages $images): RedirectResponse
    {
        $images->remove($product, $image);

        return back()->with('status', 'Đã xoá ảnh.');
    }
}
