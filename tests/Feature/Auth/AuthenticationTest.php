<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Đăng nhập');
    }

    public function test_client_logs_in_and_lands_on_home(): void
    {
        $response = $this->post('/login', ['email' => 'client@example.com', 'password' => 'password']);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));
        $this->assertNotNull($this->user('client@example.com')->last_login_at);
    }

    public function test_staff_lands_on_admin_dashboard(): void
    {
        $this->post('/login', ['email' => 'manager@example.com', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['email' => 'client@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        $this->user('client@example.com')->update(['status' => UserStatus::Blocked]);

        $this->post('/login', ['email' => 'client@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_blocked_user_with_active_session_is_logged_out(): void
    {
        $client = $this->user('client@example.com');
        $this->actingAs($client);
        $client->update(['status' => UserStatus::Blocked]);

        $this->get('/account')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'client@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'client@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->user('client@example.com'))
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_account(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_login_page_is_not_available_when_authenticated(): void
    {
        $this->actingAs($this->user('client@example.com'))->get('/login')->assertRedirect();
    }
}
