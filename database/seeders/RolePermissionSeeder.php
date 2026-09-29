<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permission slugs grouped by resource. See docs/AUTHORIZATION.md.
     *
     * @var array<string, list<string>>
     */
    public const PERMISSIONS = [
        'admin' => ['admin.access'],
        'dashboard' => ['dashboard.view'],
        'products' => ['products.view', 'products.create', 'products.update', 'products.delete', 'products.restore'],
        'categories' => ['categories.view', 'categories.create', 'categories.update', 'categories.delete', 'categories.restore'],
        'brands' => ['brands.view', 'brands.create', 'brands.update', 'brands.delete', 'brands.restore'],
        'inventory' => ['inventory.view', 'inventory.adjust'],
        'orders' => ['orders.view', 'orders.update', 'orders.cancel', 'orders.refund'],
        'users' => ['users.view', 'users.create', 'users.update', 'users.block'],
        'roles' => ['roles.manage'],
        'coupons' => ['coupons.view', 'coupons.create', 'coupons.update', 'coupons.delete'],
        'banners' => ['banners.view', 'banners.create', 'banners.update', 'banners.delete'],
        'reviews' => ['reviews.moderate'],
        'reports' => ['reports.view'],
        'settings' => ['settings.view', 'settings.update'],
        'audit' => ['audit.view'],
    ];

    /** Permissions the manager role does NOT get (admin gets everything). */
    private const MANAGER_EXCLUDED = [
        'roles.manage',
        'settings.update',
        'audit.view',
        'users.create',
        'users.update',
    ];

    public function run(): void
    {
        $all = collect(self::PERMISSIONS)
            ->flatMap(fn (array $slugs, string $group) => collect($slugs)->map(
                fn (string $slug) => Permission::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => Str::headline(str_replace('.', ' ', $slug)), 'group' => $group],
                )
            ));

        $roles = [
            Role::ADMIN => ['Administrator', 'Full system access.'],
            Role::MANAGER => ['Manager', 'Business operations without system/security administration.'],
            Role::CLIENT => ['Client', 'Storefront customer.'],
        ];

        foreach ($roles as $slug => [$name, $description]) {
            Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_system' => true],
            );
        }

        Role::where('slug', Role::ADMIN)->firstOrFail()
            ->permissions()->sync($all->pluck('id'));

        Role::where('slug', Role::MANAGER)->firstOrFail()
            ->permissions()->sync(
                $all->reject(fn (Permission $p) => in_array($p->slug, self::MANAGER_EXCLUDED, true))->pluck('id')
            );

        Role::where('slug', Role::CLIENT)->firstOrFail()->permissions()->sync([]);
    }
}
