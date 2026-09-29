<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Development-only accounts. Credentials are documented in docs/DEVELOPMENT.md.
 */
class UserSeeder extends Seeder
{
    private const DEV_PASSWORD = 'password';

    public function run(): void
    {
        $accounts = [
            ['Admin', 'admin@example.com', Role::ADMIN],
            ['Manager', 'manager@example.com', Role::MANAGER],
            ['Client', 'client@example.com', Role::CLIENT],
        ];

        foreach ($accounts as [$name, $email, $roleSlug]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => self::DEV_PASSWORD,
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ],
            );

            $user->roles()->sync([Role::where('slug', $roleSlug)->firstOrFail()->id]);
        }
    }
}
