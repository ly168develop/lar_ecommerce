<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Admins pass through Gate::before. These rules apply to other staff (e.g. managers):
 * they may list users and block/unblock customers, never other staff accounts.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users.update') && ! $target->hasPermission('admin.access');
    }

    public function block(User $user, User $target): bool
    {
        return $user->hasPermission('users.block') && ! $target->hasPermission('admin.access');
    }

    public function delete(User $user, User $target): bool
    {
        return false;
    }
}
