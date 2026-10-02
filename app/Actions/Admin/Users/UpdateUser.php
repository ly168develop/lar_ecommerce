<?php

declare(strict_types=1);

namespace App\Actions\Admin\Users;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\UserSafeguards;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly UserSafeguards $safeguards,
    ) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, password?: string|null, role_id: int}  $data
     */
    public function __invoke(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $newRole = Role::findOrFail($data['role_id']);
            $oldRoles = $target->roles()->pluck('slug')->all();

            if ($oldRoles !== [$newRole->slug]) {
                $this->safeguards->assertCanAssign($actor, $newRole);
                $this->safeguards->assertNotSelf($actor, $target, 'Bạn không thể thay đổi vai trò của chính mình.');

                if ($newRole->slug !== Role::ADMIN) {
                    $this->safeguards->assertNotLastAdmin($target, 'Không thể hạ quyền quản trị viên cuối cùng.');
                }
            }

            $before = $target->only(['name', 'email', 'phone']);
            $target->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $target->password = $data['password'];
            }
            $emailChanged = $target->isDirty('email');
            $passwordChanged = $target->isDirty('password');
            if ($emailChanged) {
                $target->email_verified_at = null;
            }
            $target->save();

            $this->audit->recordChanges('update', $target, $before, $target->only(['name', 'email', 'phone']));
            if ($passwordChanged) {
                $this->audit->record('password_change', $target, [], ['password' => 'changed']);
            }

            if ($oldRoles !== [$newRole->slug]) {
                $target->roles()->sync([$newRole->id]);
                $target->flushPermissionCache();
                $this->audit->record('role_change', $target, ['roles' => $oldRoles], ['roles' => [$newRole->slug]]);
            }

            return $target;
        });
    }
}
