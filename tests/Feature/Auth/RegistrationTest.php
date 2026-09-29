<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    /** @return array<string, string> */
    private function payload(array $override = []): array
    {
        return [
            'name' => 'Nguyễn Văn A',
            'email' => 'new@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            ...$override,
        ];
    }

    public function test_registration_screen_renders(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_user_registers_as_client_and_gets_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload())->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole(Role::CLIENT));
        $this->assertFalse($user->hasPermission('admin.access'));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_cannot_assign_roles_or_status(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin', 'status' => 'blocked', 'is_admin' => '1']));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->isActive());
    }

    public function test_password_is_hashed(): void
    {
        $this->post('/register', $this->payload());

        $this->assertNotSame('secret1234', User::where('email', 'new@example.com')->value('password'));
    }

    public function test_validation_errors(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', $this->payload(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post('/register', $this->payload(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->post('/register', $this->payload(['phone' => 'abc']))->assertSessionHasErrors('phone');
    }
}
