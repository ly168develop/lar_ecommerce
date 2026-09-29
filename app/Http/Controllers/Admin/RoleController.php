<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Roles\SyncRolePermissions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(),
        ]);
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role,
            'permissionGroups' => Permission::orderBy('group')->orderBy('slug')->get()->groupBy('group'),
            'granted' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(UpdateRolePermissionsRequest $request, Role $role, SyncRolePermissions $sync): RedirectResponse
    {
        $sync($role, array_map('intval', $request->validated('permissions', [])));

        return back()->with('status', 'Đã cập nhật quyền của vai trò.');
    }
}
