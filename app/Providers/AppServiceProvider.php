<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\MergeGuestCart;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\SettingsService;
use App\Support\CatalogCache;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Routing\Events\Routing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request: it memoises the settings table, which otherwise cost a cache read per call in views.
        $this->app->singleton(SettingsService::class);
        //
    }

    /** Any write to catalog data invalidates the versioned storefront cache (see CatalogCache). */
    private function configureCatalogCache(): void
    {
        foreach ([Product::class, ProductImage::class, ProductVariant::class, Inventory::class, Category::class, Brand::class, Review::class, Banner::class] as $model) {
            $events = in_array(SoftDeletes::class, class_uses_recursive($model), true) ? ['saved', 'deleted', 'restored'] : ['saved', 'deleted'];

            foreach ($events as $event) {
                $model::{$event}(fn () => CatalogCache::bump());
            }
        }
    }

    /**
     * Named limiters, one counter each. (Unnamed `throttle:N,M` middleware share a single
     * per-user counter across routes, which would let cart activity lock a customer out of checkout.)
     */
    private function configureRateLimiting(): void
    {
        $perUser = fn (int $perMinute) => fn (Request $request) => Limit::perMinute($perMinute)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        $perIp = fn (int $perMinute) => fn (Request $request) => Limit::perMinute($perMinute)->by($request->ip());

        RateLimiter::for('cart', $perUser(60));
        RateLimiter::for('coupon', $perUser(20));
        RateLimiter::for('checkout', $perUser(10));
        RateLimiter::for('order-pay', $perUser(10));
        RateLimiter::for('order-cancel', $perUser(10));
        RateLimiter::for('review', $perUser(10));
        RateLimiter::for('payment-return', $perIp(60));
        RateLimiter::for('webhooks', $perIp(120));
        RateLimiter::for('register', $perIp(6));
        RateLimiter::for('password-link', $perIp(6));
        RateLimiter::for('verification', $perUser(6));
        RateLimiter::for('social-login', $perIp(20));
        RateLimiter::for('password-change', $perUser(6));
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $this->configureRateLimiting();
        $this->configureCatalogCache();

        // Surface N+1 queries while developing and testing; production keeps serving the page.
        Model::preventLazyLoading(! $this->app->isProduction());

        Event::listen(Login::class, MergeGuestCart::class);

        // Per-request memos (settings, catalog cache version) must not outlive a request when the app instance is reused
        // (tests, Octane); the routing event fires once per request.
        Event::listen(Routing::class, function (): void {
            $this->app->forgetInstance(SettingsService::class);
            $this->app->forgetInstance(CatalogCache::MEMO);
        });

        // Storefront chrome: category navigation, wishlist and cart badges.
        View::composer('layouts.client', function ($view): void {
            $view->with([
                'navCategories' => CatalogCache::remember('nav-categories', 600, function () {
                    $categories = Category::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name', 'slug']);
                    $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');

                    // Plain arrays: the cache never serializes Eloquent models (serializable_classes is off).
                    $link = fn (Category $c): array => ['name' => $c->name, 'slug' => $c->slug];

                    return $categories->whereNull('parent_id')->values()
                        ->map(fn (Category $c): array => $link($c) + ['children' => $children->get($c->id, collect())->map($link)->values()->all()])
                        ->all();
                }),
                'wishlistCount' => auth()->user()?->wishlist?->items()->count() ?? 0,
                'unreadNotifications' => auth()->user()?->unreadNotifications()->count() ?? 0,
                'cartCount' => app(CartService::class)->count(auth()->user()),
            ]);
        });

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        // RBAC: permission slugs act as gate abilities (see docs/AUTHORIZATION.md).
        // Returning null lets Policies decide for abilities that are not permissions.
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->isActive()) {
                return false;
            }

            if ($user->isAdmin() || $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }
}
