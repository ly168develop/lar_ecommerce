<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\DeleteCatalogEntity;
use App\Actions\Admin\Catalog\SaveBrand;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $trashed = $request->boolean('trashed');
        $term = trim((string) $request->query('q'));

        return view('admin.brands.index', [
            'brands' => Brand::query()
                ->when($trashed, fn ($q) => $q->onlyTrashed())
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->withCount('products')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'trashed' => $trashed,
            'term' => $term,
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.create');
    }

    public function store(BrandRequest $request, SaveBrand $save): RedirectResponse
    {
        $brand = $save(null, $request->validated(), $request->file('logo'));

        return redirect()->route('admin.brands.edit', $brand)->with('status', 'Đã tạo thương hiệu.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', ['brand' => $brand]);
    }

    public function update(BrandRequest $request, Brand $brand, SaveBrand $save): RedirectResponse
    {
        $save($brand, $request->validated(), $request->file('logo'), $request->boolean('remove_logo'));

        return back()->with('status', 'Đã cập nhật thương hiệu.');
    }

    public function destroy(Brand $brand, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->delete($brand);

        return redirect()->route('admin.brands.index')->with('status', 'Đã xoá thương hiệu.');
    }

    public function restore(Brand $brand, DeleteCatalogEntity $delete): RedirectResponse
    {
        $delete->restore($brand);

        return redirect()->route('admin.brands.index')->with('status', 'Đã khôi phục thương hiệu.');
    }
}
