<?php

use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\AddressController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CategoryController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\NotificationController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\OrderPaymentController;
use App\Http\Controllers\Client\PaymentReturnController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ReviewController;
use App\Http\Controllers\Client\SeoController;
use App\Http\Controllers\Client\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('categories/{category:slug}', [ProductController::class, 'category'])->name('categories.show');

// Cart works for guests too (session cart, merged into the user's cart on login).
Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('items', 'store')->middleware('throttle:cart')->name('store');
    Route::patch('items/{item}', 'update')->name('update');
    Route::delete('items/{item}', 'destroy')->name('destroy');
    Route::delete('/', 'clear')->name('clear');
    Route::post('coupon', 'applyCoupon')->middleware('throttle:coupon')->name('coupon.apply');
    Route::delete('coupon', 'removeCoupon')->name('coupon.remove');
});

// The gateway sends the customer's browser here; authenticity = the gateway's signature, not a session.
Route::get('payments/{driver}/return', PaymentReturnController::class)->middleware('throttle:payment-return')->name('payments.return');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('account', [AccountController::class, 'index'])->name('account');
    Route::put('account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:password-change')->name('account.password.update');

    Route::get('account/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('account/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('account/addresses/{address}/edit', [AddressController::class, 'edit'])->name('addresses.edit');
    Route::put('account/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::patch('account/addresses/{address}/default', [AddressController::class, 'default'])->name('addresses.default');
    Route::delete('account/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist/{product:slug}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{product:slug}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    // Checkout needs a verified email.
    Route::middleware('verified')->group(function () {
        Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    });

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:code}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order:code}/pay', [OrderPaymentController::class, 'store'])->middleware('throttle:order-pay')->name('orders.pay');
    Route::post('orders/{order:code}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:order-cancel')->name('orders.cancel');

    Route::post('products/{product:slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:review')->name('reviews.store');
    Route::put('reviews/{review}', [ReviewController::class, 'update'])->middleware('throttle:review')->name('reviews.update');
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->middleware('throttle:review')->name('reviews.destroy');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
});
