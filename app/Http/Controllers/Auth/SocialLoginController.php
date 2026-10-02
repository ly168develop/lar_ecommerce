<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveSocialUser;
use App\Exceptions\SocialLoginException;
use App\Http\Controllers\Controller;
use App\Support\SocialProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class SocialLoginController extends Controller
{
    public function redirect(string $provider): SymfonyRedirect
    {
        abort_unless(SocialProviders::enabled($provider), 404);

        $driver = Socialite::driver($provider);

        // If someone once declined the email permission, Facebook will not ask again unless told to re-request it.
        if ($provider === 'facebook' && $driver instanceof AbstractProvider) {
            $driver->with(['auth_type' => 'rerequest']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider, ResolveSocialUser $resolve): RedirectResponse
    {
        abort_unless(SocialProviders::enabled($provider), 404);

        // The user pressed "cancel" at the provider.
        if ($request->filled('error')) {
            return $this->failed('Bạn đã huỷ đăng nhập bằng '.SocialProviders::LABELS[$provider].'.');
        }

        try {
            $social = Socialite::driver($provider)->user();
            $user = $resolve($provider, $social);
        } catch (SocialLoginException $e) {
            return $this->failed($e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return $this->failed('Không thể đăng nhập bằng '.SocialProviders::LABELS[$provider].'. Vui lòng thử lại.');
        }

        if (! $user->isActive()) {
            return $this->failed('Tài khoản của bạn đã bị khoá.');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->can('admin.access') ? route('admin.dashboard') : route('home'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
