<?php

declare(strict_types=1);

namespace App\Actions\Admin\Users;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string, role_id: int}  $data
     */
    public function __invoke(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => UserStatus::Active,
            ]);
            // Staff accounts are created by an admin, so the email is trusted.
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->roles()->sync([$data['role_id']]);

            $this->audit->record('create', $user, [], [
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles()->pluck('slug')->all(),
            ]);

            return $user;
        });
    }
}
