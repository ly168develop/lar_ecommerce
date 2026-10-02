<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->user = User::factory()->create(['name' => 'Tên cũ', 'phone' => null, 'email_verified_at' => now(), 'password' => 'OldPass123']);
    }

    public function test_guests_cannot_reach_account_actions(): void
    {
        $this->put('/account/profile', ['name' => 'X'])->assertRedirect(route('login'));
        $this->put('/account/password', [])->assertRedirect(route('login'));
    }

    public function test_account_page_shows_the_account_menu_and_forms(): void
    {
        $this->actingAs($this->user)->get('/account')->assertOk()
            ->assertSee('Thông tin cá nhân')->assertSee('Đổi mật khẩu')
            ->assertSee('Sổ địa chỉ')->assertSee('aria-current="page"', false);
    }

    public function test_orders_and_addresses_pages_share_the_account_menu(): void
    {
        foreach (['/orders', '/account/addresses', '/wishlist', '/notifications'] as $url) {
            $this->actingAs($this->user)->get($url)->assertOk()->assertSee('aria-label="Tài khoản"', false);
        }
    }

    public function test_profile_can_be_updated_and_is_audited(): void
    {
        $this->actingAs($this->user)->put('/account/profile', ['name' => 'Tên mới', 'phone' => '0901 234 567'])
            ->assertRedirect(route('account'))->assertSessionHas('status');

        $this->assertSame('Tên mới', $this->user->fresh()->name);
        $this->assertSame('0901 234 567', $this->user->fresh()->phone);
        $this->assertTrue(AuditLog::where('entity_id', $this->user->id)->where('action', 'update')->exists());
    }

    public function test_profile_cannot_change_email_status_or_roles_through_mass_assignment(): void
    {
        $email = $this->user->email;

        $this->actingAs($this->user)->put('/account/profile', ['name' => 'Ok', 'email' => 'hacker@example.com', 'status' => 'blocked', 'role_id' => 1]);

        $fresh = $this->user->fresh();
        $this->assertSame($email, $fresh->email);
        $this->assertSame('active', $fresh->status->value);
        $this->assertFalse($fresh->isAdmin());
    }

    public function test_profile_validation(): void
    {
        $this->actingAs($this->user)->put('/account/profile', ['name' => '', 'phone' => 'abc'])->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_password_requires_the_current_password(): void
    {
        $this->actingAs($this->user)->put('/account/password', [
            'current_password' => 'wrong', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPass123', $this->user->fresh()->password));
    }

    public function test_password_is_changed_hashed_and_audited_without_leaking_it(): void
    {
        $this->actingAs($this->user)->put('/account/password', [
            'current_password' => 'OldPass123', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123',
        ])->assertRedirect(route('account'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass123', $this->user->fresh()->password));
        $log = AuditLog::where('action', 'password_change')->where('entity_id', $this->user->id)->firstOrFail();
        $this->assertStringNotContainsString('NewPass123', json_encode($log->new_values));
    }

    public function test_new_password_must_differ_be_confirmed_and_meet_the_policy(): void
    {
        $this->actingAs($this->user)->put('/account/password', ['current_password' => 'OldPass123', 'password' => 'OldPass123', 'password_confirmation' => 'OldPass123'])->assertSessionHasErrors('password');
        $this->actingAs($this->user)->put('/account/password', ['current_password' => 'OldPass123', 'password' => 'NewPass123', 'password_confirmation' => 'Different1'])->assertSessionHasErrors('password');
        $this->actingAs($this->user)->put('/account/password', ['current_password' => 'OldPass123', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    }
}
