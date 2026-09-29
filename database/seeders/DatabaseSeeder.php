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
            $this->call([UserSeeder::class, CatalogSeeder::class, DemoOrdersSeeder::class]);
        }
    }
}
