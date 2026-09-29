<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'staff'])
    ->group(function () {
        Route::get('/', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');

        // Users — record-level rules are enforced by UserPolicy / actions.
        Route::get('users', [UserController::class, 'index'])->middleware('can:users.view')->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->middleware('can:users.create')->name('users.create');
        Route::post('users', [UserController::class, 'store'])->middleware('can:users.create')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('can:users.view')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('can:users.update')->name('users.update');
        Route::patch('users/{user}/status', [UserStatusController::class, 'update'])->middleware('can:users.block')->name('users.status');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('can:users.update')->name('users.destroy');

        // Roles & permissions (admin only by default).
        Route::middleware('can:roles.manage')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
            Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        });

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit-logs.index');

        // Catalog: categories, brands, products (soft-deleted rows can be listed and restored).
        foreach ([
            'categories' => [CategoryController::class, 'category'],
            'brands' => [BrandController::class, 'brand'],
            'products' => [ProductController::class, 'product'],
        ] as $resource => [$controller, $param]) {
            Route::prefix($resource)->name("{$resource}.")->controller($controller)->group(function () use ($resource, $param) {
                Route::get('/', 'index')->middleware("can:{$resource}.view")->name('index');
                Route::get('create', 'create')->middleware("can:{$resource}.create")->name('create');
                Route::post('/', 'store')->middleware("can:{$resource}.create")->name('store');
                Route::get("{{$param}}/edit", 'edit')->middleware("can:{$resource}.update")->name('edit');
                Route::put("{{$param}}", 'update')->middleware("can:{$resource}.update")->name('update');
                Route::delete("{{$param}}", 'destroy')->middleware("can:{$resource}.delete")->name('destroy');
                Route::post("{{$param}}/restore", 'restore')->withTrashed()->middleware("can:{$resource}.restore")->name('restore');
            });
        }

        // Orders: list/detail need orders.view; every action re-checks its own permission.
        Route::prefix('orders')->name('orders.')->controller(OrderController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:orders.view')->name('index');
            Route::get('{order}', 'show')->middleware('can:orders.view')->name('show');
            Route::post('{order}/status', 'status')->middleware('can:orders.update')->name('status');
            Route::post('{order}/payment/paid', 'markPaid')->middleware('can:orders.update')->name('paid');
            Route::post('{order}/payment/refund', 'refund')->middleware('can:orders.refund')->name('refund');
        });

        // Reports (read-only; CSV export shares the permission).
        Route::prefix('reports')->name('reports.')->middleware('can:reports.view')->controller(ReportController::class)->group(function () {
            $reports = implode('|', array_keys(ReportController::REPORTS));
            Route::get('/{report?}', 'show')->where('report', $reports)->name('show');
            Route::get('{report}/export', 'export')->where('report', $reports)->name('export');
        });

        // Review moderation.
        Route::prefix('reviews')->name('reviews.')->middleware('can:reviews.moderate')->controller(ReviewController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('{review}', 'moderate')->name('moderate');
            Route::delete('{review}', 'destroy')->name('destroy');
        });

        // Store settings: managers may look, only settings.update may save.
        Route::get('settings', [SettingsController::class, 'edit'])->middleware('can:settings.view')->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->middleware('can:settings.update')->name('settings.update');

        // Homepage banners.
        Route::prefix('banners')->name('banners.')->controller(BannerController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:banners.view')->name('index');
            Route::get('create', 'create')->middleware('can:banners.create')->name('create');
            Route::post('/', 'store')->middleware('can:banners.create')->name('store');
            Route::get('{banner}/edit', 'edit')->middleware('can:banners.update')->name('edit');
            Route::put('{banner}', 'update')->middleware('can:banners.update')->name('update');
            Route::delete('{banner}', 'destroy')->middleware('can:banners.delete')->name('destroy');
        });

        // Coupons (soft delete only; usages stay on past orders).
        Route::prefix('coupons')->name('coupons.')->controller(CouponController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:coupons.view')->name('index');
            Route::get('create', 'create')->middleware('can:coupons.create')->name('create');
            Route::post('/', 'store')->middleware('can:coupons.create')->name('store');
            Route::get('{coupon}/edit', 'edit')->middleware('can:coupons.update')->name('edit');
            Route::put('{coupon}', 'update')->middleware('can:coupons.update')->name('update');
            Route::delete('{coupon}', 'destroy')->middleware('can:coupons.delete')->name('destroy');
        });

        // Product images & variants (need products.update; children are scoped to their product).
        Route::scopeBindings()->middleware('can:products.update')->prefix('products/{product}')->name('products.')->group(function () {
            Route::post('images', [ProductImageController::class, 'store'])->name('images.store');
            Route::patch('images/{image}/primary', [ProductImageController::class, 'primary'])->name('images.primary');
            Route::patch('images/{image}/move', [ProductImageController::class, 'move'])->name('images.move');
            Route::patch('images/{image}', [ProductImageController::class, 'update'])->name('images.update');
            Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');

            Route::post('variants', [ProductVariantController::class, 'store'])->name('variants.store');
            Route::put('variants/{variant}', [ProductVariantController::class, 'update'])->name('variants.update');
            Route::delete('variants/{variant}', [ProductVariantController::class, 'destroy'])->name('variants.destroy');
        });

        // Inventory
        Route::prefix('inventory')->name('inventory.')->controller(InventoryController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:inventory.view')->name('index');
            Route::get('{inventory}', 'show')->middleware('can:inventory.view')->name('show');
            Route::post('{inventory}/receive', 'receive')->middleware('can:inventory.adjust')->name('receive');
            Route::post('{inventory}/adjust', 'adjust')->middleware('can:inventory.adjust')->name('adjust');
            Route::patch('{inventory}/threshold', 'threshold')->middleware('can:inventory.adjust')->name('threshold');
        });
    });
