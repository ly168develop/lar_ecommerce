<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    /** A custom staff role that may manage users but is not an administrator. */
    private function userManager(): User
    {
        $role = Role::create(['name' => 'Support', 'slug' => 'support', 'description' => 'x']);
        $role->permissions()->sync(Permission::whereIn('slug', ['admin.access', 'users.view', 'users.create', 'users.update'])->pluck('id'));

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function roleId(string $slug): int
    {
        return (int) Role::where('slug', $slug)->value('id');
    }

    public function test_a_non_admin_cannot_create_an_administrator(): void
    {
        $actor = $this->userManager();

        $this->actingAs($actor)->post('/admin/users', [
            'name' => 'Kẻ mạo danh', 'email' => 'sneaky@example.com', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
            'role_id' => $this->roleId(Role::ADMIN),
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_a_non_admin_cannot_promote_a_user_to_administrator(): void
    {
        $actor = $this->userManager();
        $target = User::where('email', 'client@example.com')->firstOrFail();

        $this->actingAs($actor)->put("/admin/users/{$target->id}", [
            'name' => $target->name, 'email' => $target->email, 'role_id' => $this->roleId(Role::ADMIN),
        ])->assertSessionHasErrors('role_id');

        $this->assertFalse($target->fresh()->isAdmin());
    }

    public function test_a_non_admin_can_still_assign_roles_that_carry_no_extra_power(): void
    {
        $actor = $this->userManager();

        $this->actingAs($actor)->post('/admin/users', [
            'name' => 'Khách mới', 'email' => 'fine@example.com', 'password' => 'Secret123', 'password_confirmation' => 'Secret123',
            'role_id' => $this->roleId(Role::CLIENT),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'fine@example.com']);
    }

    public function test_storage_route_of_the_private_disk_needs_a_signature(): void
    {
        $this->get('/storage/anything.txt')->assertStatus(403);
        $this->put('/storage/anything.txt', ['x' => 'y'])->assertStatus(403);
    }

    public function test_uploads_must_be_real_images_and_are_not_trusted_by_name(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $php = UploadedFile::fake()->createWithContent('shell.php.jpg', "<?php system(\$_GET['c']); ?>");
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

        foreach ([$php, $svg] as $file) {
            $this->actingAs($admin)->post('/admin/banners', [
                'title' => 'Bad', 'layout' => 'full', 'text_position' => 'left', 'image' => $file,
            ])->assertSessionHasErrors('image');
        }
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_oversized_pixel_dimensions_are_rejected_before_decoding(): void
    {
        config(['shop.image.max_pixels' => 100]);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->actingAs($admin)->post('/admin/banners', [
            'title' => 'Big', 'layout' => 'full', 'text_position' => 'left', 'image' => UploadedFile::fake()->image('big.png', 50, 50),
        ])->assertSessionHasErrors('image');
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $cookie = collect($this->get('/login')->headers->getCookies())->first(fn ($c) => str_contains($c->getName(), 'session'));

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_login_ignores_an_external_redirect_target(): void
    {
        $this->get('/account?next=https://evil.example')->assertRedirect(route('login'));

        $this->post('/login', ['email' => 'client@example.com', 'password' => 'password', 'redirect' => 'https://evil.example', 'next' => 'https://evil.example'])
            ->assertRedirect();
        $this->assertStringNotContainsString('evil.example', (string) session('url.intended'));
    }

    public function test_hostile_search_and_sort_input_is_harmless(): void
    {
        foreach (["' OR 1=1 --", '%', '\\', '"><script>alert(1)</script>', str_repeat('a', 5000)] as $q) {
            // Free text is only ever a bound LIKE parameter: it is searched, never executed.
            $this->assertContains($this->get('/products?'.http_build_query(['q' => $q]))->getStatusCode(), [200, 302]); // 302: over the 100 character limit
            // Structured filters are validated: junk is bounced back, never a 500.
            $this->assertContains($this->get('/products?'.http_build_query(['sort' => $q, 'brand_id' => $q, 'min_price' => $q]))->getStatusCode(), [200, 302]);
        }
    }

    public function test_user_content_is_escaped_in_the_storefront(): void
    {
        $payload = '<script>alert("x")</script>';
        $user = User::factory()->create(['name' => $payload, 'email_verified_at' => now()]);

        $this->actingAs($user)->get('/account')->assertOk()->assertDontSee($payload, false)->assertSee(e($payload), false);
    }
}
