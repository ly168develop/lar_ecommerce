<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\SaveBanner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('sort_order')->orderBy('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.banners.create');
    }

    public function store(BannerRequest $request, SaveBanner $save): RedirectResponse
    {
        $banner = $save(null, $request->validated(), $request->file('image'));

        return redirect()->route('admin.banners.edit', $banner)->with('status', 'Đã tạo banner.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', ['banner' => $banner]);
    }

    public function update(BannerRequest $request, Banner $banner, SaveBanner $save): RedirectResponse
    {
        $save($banner, $request->validated(), $request->file('image'));

        return back()->with('status', 'Đã cập nhật banner.');
    }

    public function destroy(Banner $banner, SaveBanner $save): RedirectResponse
    {
        $save->delete($banner);

        return redirect()->route('admin.banners.index')->with('status', 'Đã xoá banner.');
    }
}
