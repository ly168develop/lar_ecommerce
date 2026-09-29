<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\MergeGuestCart;
use App\Models\Category;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Event::listen(Login::class, MergeGuestCart::class);

        // Storefront chrome: category navigation, wishlist and cart badges.
        View::composer('layouts.client', function ($view): void {
            $categories = Category::active()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name', 'slug']);
            $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');

            $view->with([
                'navCategories' => $categories->whereNull('parent_id')->values()
                    ->each(fn (Category $c) => $c->setRelation('children', $children->get($c->id, collect()))),
                'wishlistCount' => auth()->user()?->wishlist?->items()->count() ?? 0,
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
