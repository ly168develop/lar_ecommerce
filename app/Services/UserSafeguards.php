<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Business rules that keep the system administrable. They live here (not in the
 * policy) because Gate::before lets admins through every policy check.
 */
class UserSafeguards
{
    public function assertNotSelf(User $actor, User $target, string $message): void
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages(['user' => $message]);
        }
    }

    /** The system must always keep at least one active admin. */
    public function assertNotLastAdmin(User $target, string $message): void
    {
        if (! $target->isAdmin()) {
            return;
        }

        $otherActiveAdmins = User::query()
            ->whereKeyNot($target->getKey())
            ->where('status', UserStatus::Active->value)
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::ADMIN))
            ->exists();

        if (! $otherActiveAdmins) {
            throw ValidationException::withMessages(['user' => $message]);
        }
    }
}
