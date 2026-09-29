<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    public function test_admin_has_every_permission(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertSame(Permission::count(), $admin->permissions()->count());
    }

    public function test_manager_cannot_manage_roles_or_settings_but_can_manage_orders(): void
    {
        $manager = User::where('email', 'manager@example.com')->firstOrFail();

        $this->assertTrue($manager->hasPermission('admin.access'));
        $this->assertTrue($manager->hasPermission('orders.update'));
        $this->assertFalse($manager->hasPermission('roles.manage'));
        $this->assertFalse($manager->hasPermission('settings.update'));
        $this->assertFalse($manager->hasPermission('audit.view'));
    }

    public function test_client_has_no_admin_permissions(): void
    {
        $client = User::where('email', 'client@example.com')->firstOrFail();

        $this->assertTrue($client->hasRole(Role::CLIENT));
        $this->assertFalse($client->hasPermission('admin.access'));
        $this->assertCount(0, $client->permissions());
    }

    public function test_seeders_are_idempotent(): void
    {
        $roles = Role::count();
        $permissions = Permission::count();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);

        $this->assertSame($roles, Role::count());
        $this->assertSame($permissions, Permission::count());
        $this->assertSame(3, User::count());
    }
}
