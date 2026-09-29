<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Exceptions\SocialLoginException;
use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * Maps an OAuth identity to a local user: an already linked account, an existing user with the same
 * (verified) email, or a brand new customer.
 */
class ResolveSocialUser
{
    /** @throws SocialLoginException with a message safe to show to the visitor */
    public function __invoke(string $provider, SocialUser $social): User
    {
        $linked = SocialAccount::query()->with('user')->where('provider', $provider)->where('provider_id', (string) $social->getId())->first();
        if ($linked?->user) {
            return $linked->user;
        }

        $email = strtolower(trim((string) $social->getEmail()));
        if ($email === '') {
            // Field names only, never values: enough to tell "permission missing" from "account has no email".
            Log::warning('Social login without email', [
                'provider' => $provider,
                'returned_fields' => array_keys((array) ($social->user ?? [])),
                'granted_permissions' => $this->grantedPermissions($provider, $social),
            ]);

            throw new SocialLoginException('Tài khoản '.ucfirst($provider).' của bạn không cung cấp email. Vui lòng đăng ký bằng email.');
        }
        if (! $this->emailIsVerified($provider, $social)) {
            throw new SocialLoginException('Email của tài khoản '.ucfirst($provider).' chưa được xác minh.');
        }

        return DB::transaction(function () use ($provider, $social, $email): User {
            $existing = User::withTrashed()->where('email', $email)->lockForUpdate()->first();

            if ($existing?->trashed()) {
                throw new SocialLoginException('Tài khoản này không thể đăng nhập.');
            }

            // Linking to a local account is only safe when that account's email was proven to be its owner's:
            // otherwise someone could pre-register a victim's email and inherit the victim's later social login.
            if ($existing && $existing->email_verified_at === null) {
                throw new SocialLoginException('Email này đã đăng ký nhưng chưa được xác minh. Hãy đăng nhập bằng mật khẩu hoặc đặt lại mật khẩu.');
            }

            $user = $existing ?? $this->createCustomer($social, $email);

            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_id' => (string) $social->getId(),
                'email' => $email,
            ]);

            return $user;
        });
    }

    /**
     * Diagnostics only: which permissions the visitor actually granted (Facebook: "email" => "granted" | "declined").
     *
     * @return array<string, string>|string
     */
    private function grantedPermissions(string $provider, SocialUser $social): array|string
    {
        if ($provider !== 'facebook' || ! isset($social->token)) {
            return 'n/a';
        }

        try {
            $rows = Http::timeout(5)->get('https://graph.facebook.com/me/permissions', ['access_token' => $social->token])->json('data') ?? [];

            return collect($rows)->pluck('status', 'permission')->all();
        } catch (\Throwable $e) {
            return 'lookup failed: '.class_basename($e);
        }
    }

    private function createCustomer(SocialUser $social, string $email): User
    {
        $user = User::create([
            'name' => Str::limit(trim((string) ($social->getName() ?: Str::before($email, '@'))), 255, ''),
            'email' => $email,
            // Never used to sign in; the person can set a real one through "Quên mật khẩu".
            'password' => Str::random(40),
            'status' => UserStatus::Active,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->roles()->attach(Role::where('slug', Role::CLIENT)->firstOrFail());

        return $user;
    }

    /** Google states it explicitly; Facebook only returns an email once it has been confirmed. */
    private function emailIsVerified(string $provider, SocialUser $social): bool
    {
        if ($provider !== 'google') {
            return true;
        }

        $raw = $social->user ?? [];

        return filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
