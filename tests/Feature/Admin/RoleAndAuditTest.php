<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
    }

    public function test_only_admin_can_manage_roles(): void
    {
        $manager = Role::where('slug', Role::MANAGER)->firstOrFail();

        $this->actingAs($this->manager)->get('/admin/roles')->assertForbidden();
        $this->actingAs($this->manager)->put("/admin/roles/{$manager->id}", ['permissions' => []])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/roles')->assertOk()->assertSee('Manager');
        $this->actingAs($this->admin)->get("/admin/roles/{$manager->id}/edit")->assertOk()->assertSee('orders.update');
    }

    public function test_admin_updates_role_permissions_and_change_is_audited(): void
    {
        $manager = Role::where('slug', Role::MANAGER)->firstOrFail();
        $keep = Permission::whereIn('slug', ['admin.access', 'dashboard.view'])->pluck('id')->all();

        $this->actingAs($this->admin)->put("/admin/roles/{$manager->id}", ['permissions' => $keep])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $manager->permissions()->count());
        $this->assertFalse($this->manager->fresh()->hasPermission('orders.update'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'permission_change', 'entity_type' => Role::class, 'entity_id' => $manager->id]);
    }

    public function test_admin_role_is_not_editable(): void
    {
        $adminRole = Role::where('slug', Role::ADMIN)->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/roles/{$adminRole->id}", ['permissions' => []])
            ->assertSessionHasErrors('role');

        $this->assertGreaterThan(0, $adminRole->permissions()->count());
    }

    public function test_unknown_permission_id_is_rejected(): void
    {
        $manager = Role::where('slug', Role::MANAGER)->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/roles/{$manager->id}", ['permissions' => [999999]])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_only_admin_can_view_audit_logs(): void
    {
        $this->actingAs($this->manager)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk();
    }

    public function test_audit_log_page_shows_recorded_actions(): void
    {
        $manager = Role::where('slug', Role::MANAGER)->firstOrFail();
        $this->actingAs($this->admin)->put("/admin/roles/{$manager->id}", ['permissions' => []]);

        $this->actingAs($this->admin)->get('/admin/audit-logs?action=permission_change')
            ->assertOk()->assertSee('permission_change')->assertSee('Role #'.$manager->id);
    }
}
