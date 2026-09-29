<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Catalog\SaveCoupon;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => Coupon::latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.coupons.create');
    }

    public function store(CouponRequest $request, SaveCoupon $save): RedirectResponse
    {
        $coupon = $save(null, $request->validated());

        return redirect()->route('admin.coupons.edit', $coupon)->with('status', 'Đã tạo mã giảm giá.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', ['coupon' => $coupon]);
    }

    public function update(CouponRequest $request, Coupon $coupon, SaveCoupon $save): RedirectResponse
    {
        $save($coupon, $request->validated());

        return back()->with('status', 'Đã cập nhật mã giảm giá.');
    }

    public function destroy(Coupon $coupon, SaveCoupon $save): RedirectResponse
    {
        $save->delete($coupon);

        return redirect()->route('admin.coupons.index')->with('status', 'Đã xoá mã giảm giá.');
    }
}
