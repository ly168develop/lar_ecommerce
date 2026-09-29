<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (! app()->isProduction()) {
            // Same demo catalogue and orders on every run (Faker is otherwise random, which made the seeder tests flaky).
            fake()->seed(20260929);

            $this->call([UserSeeder::class, CatalogSeeder::class, DemoOrdersSeeder::class]);
        }
    }
}
