<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Users\SetUserStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserStatusController extends Controller
{
    public function update(Request $request, User $user, SetUserStatus $setUserStatus): RedirectResponse
    {
        $this->authorize('block', $user);

        $data = $request->validate([
            'status' => ['required', Rule::enum(UserStatus::class)],
        ]);

        $setUserStatus($request->user(), $user, UserStatus::from($data['status']));

        return back()->with('status', 'Đã cập nhật trạng thái tài khoản.');
    }
}
