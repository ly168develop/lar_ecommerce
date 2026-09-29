<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserStatus;
use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        config([
            'services.google.client_id' => 'gid', 'services.google.client_secret' => 'gsecret',
            'services.facebook.client_id' => 'fid', 'services.facebook.client_secret' => 'fsecret', 'services.facebook.enabled' => true,
        ]);
    }

    /** @param  array<string, mixed>  $raw */
    private function fakeProvider(string $provider, string $id, ?string $email, array $raw = ['email_verified' => true], string $name = 'Nguyễn Văn A'): void
    {
        $social = (new SocialUser)->map(['id' => $id, 'name' => $name, 'email' => $email])->setRaw($raw);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_buttons_show_only_for_configured_providers(): void
    {
        $this->get('/login')->assertSee('Tiếp tục với Google')->assertSee('Tiếp tục với Facebook');

        config(['services.facebook.client_secret' => null]);
        $this->get('/login')->assertSee('Tiếp tục với Google')->assertDontSee('Tiếp tục với Facebook');
        $this->get('/register')->assertSee('Tiếp tục với Google');

        config(['services.google.client_id' => null]);
        $this->get('/login')->assertDontSee('Tiếp tục với');
    }

    public function test_facebook_can_be_switched_off_without_removing_its_keys(): void
    {
        config(['services.facebook.enabled' => false]);

        $this->get('/login')->assertSee('Tiếp tục với Google')->assertDontSee('Tiếp tục với Facebook');
        $this->get('/auth/facebook/redirect')->assertNotFound();
        $this->get('/auth/facebook/callback')->assertNotFound();
    }

    public function test_unconfigured_or_unknown_provider_is_not_found(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/auth/google/redirect')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
        $this->get('/auth/github/redirect')->assertNotFound();
    }

    public function test_redirect_goes_to_the_provider(): void
    {
        $this->get('/auth/google/redirect')->assertRedirect()
            ->assertRedirectContains('accounts.google.com');
    }

    public function test_facebook_redirect_re_requests_a_declined_email_permission(): void
    {
        $this->get('/auth/facebook/redirect')->assertRedirectContains('facebook.com')->assertRedirectContains('auth_type=rerequest')->assertRedirectContains('scope=email');
    }

    public function test_new_visitor_gets_a_verified_customer_account_and_is_signed_in(): void
    {
        $this->fakeProvider('google', 'g-1', 'New.Person@Example.com');

        $this->get('/auth/google/callback')->assertRedirect(route('home'));

        $user = User::where('email', 'new.person@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->roles()->where('slug', 'client')->exists());
        $this->assertSame('Nguyễn Văn A', $user->name);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-1']);
    }

    public function test_returning_user_signs_in_through_the_linked_account_even_if_email_changed(): void
    {
        $this->fakeProvider('google', 'g-1', 'first@example.com');
        $this->get('/auth/google/callback');
        $user = User::where('email', 'first@example.com')->firstOrFail();
        auth()->logout();

        $this->fakeProvider('google', 'g-1', 'renamed@example.com');
        $this->get('/auth/google/callback')->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
        $this->assertSame(1, SocialAccount::count());
    }

    public function test_existing_verified_user_is_linked_by_email(): void
    {
        $user = User::factory()->create(['email' => 'shopper@example.com', 'email_verified_at' => now()]);
        $this->fakeProvider('facebook', 'fb-9', 'shopper@example.com', []);

        $this->get('/auth/facebook/callback')->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'facebook']);
    }

    public function test_existing_unverified_user_is_never_linked(): void
    {
        $victimEmail = 'victim@example.com';
        User::factory()->create(['email' => $victimEmail, 'email_verified_at' => null]);
        $this->fakeProvider('google', 'g-evil', $victimEmail);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_google_email_must_be_verified(): void
    {
        $this->fakeProvider('google', 'g-2', 'unverified@example.com', ['email_verified' => false]);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_missing_email_is_refused(): void
    {
        $this->fakeProvider('facebook', 'fb-1', null, []);

        $this->get('/auth/facebook/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_locked_and_deleted_accounts_cannot_sign_in(): void
    {
        $locked = User::factory()->create(['email' => 'locked@example.com', 'email_verified_at' => now(), 'status' => UserStatus::Blocked]);
        $this->fakeProvider('google', 'g-3', 'locked@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $gone = User::factory()->create(['email' => 'gone@example.com', 'email_verified_at' => now()]);
        $gone->delete();
        $this->fakeProvider('google', 'g-4', 'gone@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotNull($locked->fresh());
    }

    public function test_cancelling_at_the_provider_returns_to_login_with_a_message(): void
    {
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_provider_failure_is_reported_without_leaking_details(): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andThrow(new \RuntimeException('secret internals'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->followingRedirects()->get('/auth/google/callback')->assertDontSee('secret internals');
    }
}
