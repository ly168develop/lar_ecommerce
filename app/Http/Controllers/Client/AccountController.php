<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\UpdatePasswordRequest;
use App\Http\Requests\Client\UpdateProfileRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('client.account', [
            'user' => $user,
            'hasSocialLogin' => $user->socialAccounts()->exists(),
            'recentOrders' => $user->orders()->latest('id')->limit(3)->get(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $before = $user->only(['name', 'phone']);

        $user->update($request->validated());

        $this->audit->recordChanges('update', $user, $before, $user->only(['name', 'phone']));

        return redirect()->route('account')->with('status', 'Đã cập nhật thông tin tài khoản.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        $this->audit->record('password_change', $user, [], ['password' => 'changed']);
        $request->session()->regenerate();

        return redirect()->route('account')->with('status', 'Đã đổi mật khẩu.');
    }
}
