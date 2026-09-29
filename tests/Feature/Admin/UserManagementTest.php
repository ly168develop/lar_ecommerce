<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\UserSafeguards;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
        $this->client = User::where('email', 'client@example.com')->firstOrFail();
    }

    private function roleId(string $slug): int
    {
        return Role::where('slug', $slug)->value('id');
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return [
            'name' => 'Nhân viên mới',
            'email' => 'staff@example.com',
            'phone' => '0901234567',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role_id' => $this->roleId(Role::MANAGER),
            ...$override,
        ];
    }

    public function test_index_lists_and_filters_users(): void
    {
        $this->actingAs($this->admin)->get('/admin/users')->assertOk()->assertSee('client@example.com');

        $this->actingAs($this->admin)->get('/admin/users?q=manager')
            ->assertOk()->assertSee('manager@example.com')->assertDontSee('client@example.com');

        $this->actingAs($this->admin)->get('/admin/users?role=client')
            ->assertOk()->assertSee('client@example.com')->assertDontSee('manager@example.com');
    }

    public function test_client_cannot_reach_user_management(): void
    {
        $this->actingAs($this->client)->get('/admin/users')->assertForbidden();
    }

    public function test_manager_can_view_but_not_create_or_edit(): void
    {
        $this->actingAs($this->manager)->get('/admin/users')->assertOk();
        $this->actingAs($this->manager)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($this->manager)->post('/admin/users', $this->payload())->assertForbidden();
        $this->actingAs($this->manager)->put("/admin/users/{$this->client->id}", $this->payload())->assertForbidden();
        $this->actingAs($this->manager)->delete("/admin/users/{$this->client->id}")->assertForbidden();
    }

    public function test_admin_creates_user_and_action_is_audited(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->payload())->assertRedirect();

        $user = User::where('email', 'staff@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(Role::MANAGER));
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create', 'entity_type' => User::class, 'entity_id' => $user->id, 'user_id' => $this->admin->id,
        ]);
    }

    public function test_audit_log_never_stores_passwords(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->client->id}", $this->payload([
            'email' => 'client@example.com', 'role_id' => $this->roleId(Role::CLIENT),
        ]))->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('secret1234', AuditLog::all()->toJson());
    }

    public function test_admin_updates_user_and_role_change_is_audited(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->client->id}", $this->payload([
            'name' => 'Đổi tên', 'email' => 'client@example.com', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $this->client->refresh();
        $this->assertSame('Đổi tên', $this->client->name);
        $this->assertTrue($this->client->hasRole(Role::MANAGER));
        $this->assertDatabaseHas('audit_logs', ['action' => 'role_change', 'entity_id' => $this->client->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'entity_id' => $this->client->id]);
    }

    public function test_changing_email_resets_verification(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->client->id}", $this->payload([
            'email' => 'changed@example.com', 'role_id' => $this->roleId(Role::CLIENT),
        ]));

        $this->assertNull($this->client->fresh()->email_verified_at);
    }

    public function test_email_must_be_unique(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['email' => 'client@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_change_own_role_or_demote_last_admin(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", $this->payload([
            'name' => 'Admin', 'email' => 'admin@example.com', 'role_id' => $this->roleId(Role::CLIENT),
        ]))->assertSessionHasErrors('user');

        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_admin_cannot_block_or_delete_self(): void
    {
        $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/status", ['status' => 'blocked'])
            ->assertSessionHasErrors('user');
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertSessionHasErrors('user');

        $this->assertTrue($this->admin->fresh()->isActive());
        $this->assertNotSoftDeleted($this->admin);
    }

    public function test_safeguard_refuses_to_remove_the_last_active_admin(): void
    {
        $safeguards = app(UserSafeguards::class);

        try {
            $safeguards->assertNotLastAdmin($this->admin, 'last');
            $this->fail('Expected the last admin to be protected.');
        } catch (ValidationException $e) {
            $this->assertSame(['last'], $e->errors()['user']);
        }

        $second = User::factory()->create();
        $second->roles()->sync([$this->roleId(Role::ADMIN)]);
        $safeguards->assertNotLastAdmin($this->admin, 'last');

        $second->update(['status' => UserStatus::Blocked]);
        $this->expectException(ValidationException::class);
        $safeguards->assertNotLastAdmin($this->admin, 'last');
    }

    public function test_blocking_user_revokes_sessions_and_is_audited(): void
    {
        DB::table('sessions')->insert([
            'id' => 'abc', 'user_id' => $this->client->id, 'payload' => 'x', 'last_activity' => time(),
        ]);

        $this->actingAs($this->admin)->patch("/admin/users/{$this->client->id}/status", ['status' => 'blocked'])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Blocked, $this->client->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'status_change', 'entity_id' => $this->client->id]);
    }

    public function test_manager_can_block_client_but_not_staff(): void
    {
        $this->actingAs($this->manager)->patch("/admin/users/{$this->client->id}/status", ['status' => 'blocked'])
            ->assertSessionHasNoErrors();
        $this->assertSame(UserStatus::Blocked, $this->client->fresh()->status);

        $this->actingAs($this->manager)->patch("/admin/users/{$this->admin->id}/status", ['status' => 'blocked'])
            ->assertForbidden();
        $this->assertTrue($this->admin->fresh()->isActive());
    }

    public function test_invalid_status_value_is_rejected(): void
    {
        $this->actingAs($this->admin)->patch("/admin/users/{$this->client->id}/status", ['status' => 'banana'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_soft_deletes_user(): void
    {
        $this->actingAs($this->admin)->delete("/admin/users/{$this->client->id}")
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted($this->client);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delete', 'entity_id' => $this->client->id]);
    }

    public function test_mass_assignment_of_status_via_update_is_ignored(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->client->id}", $this->payload([
            'email' => 'client@example.com', 'role_id' => $this->roleId(Role::CLIENT), 'status' => 'blocked', 'email_verified_at' => null,
        ]));

        $this->assertTrue($this->client->fresh()->isActive());
    }
}
