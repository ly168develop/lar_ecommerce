<?php

declare(strict_types=1);

namespace App\Actions\Admin\Roles;

use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncRolePermissions
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<int>  $permissionIds
     */
    public function __invoke(Role $role, array $permissionIds): void
    {
        // Admin is all-powerful by design (Gate::before); its matrix is not editable.
        if ($role->slug === Role::ADMIN) {
            throw ValidationException::withMessages(['role' => 'Vai trò quản trị viên luôn có toàn quyền và không thể chỉnh sửa.']);
        }

        DB::transaction(function () use ($role, $permissionIds): void {
            $old = $role->permissions()->pluck('slug')->sort()->values()->all();
            $role->permissions()->sync($permissionIds);
            $new = $role->permissions()->pluck('slug')->sort()->values()->all();

            if ($old !== $new) {
                $this->audit->record('permission_change', $role, ['permissions' => $old], ['permissions' => $new]);
            }
        });
    }
}
