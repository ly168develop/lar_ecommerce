<?php

use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CategoryController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\OrderPaymentController;
use App\Http\Controllers\Client\PaymentReturnController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('categories/{category:slug}', [ProductController::class, 'category'])->name('categories.show');

// Cart works for guests too (session cart, merged into the user's cart on login).
Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('items', 'store')->middleware('throttle:60,1')->name('store');
    Route::patch('items/{item}', 'update')->name('update');
    Route::delete('items/{item}', 'destroy')->name('destroy');
    Route::delete('/', 'clear')->name('clear');
    Route::post('coupon', 'applyCoupon')->middleware('throttle:20,1')->name('coupon.apply');
    Route::delete('coupon', 'removeCoupon')->name('coupon.remove');
});

// The gateway sends the customer's browser here; authenticity = the gateway's signature, not a session.
Route::get('payments/{driver}/return', PaymentReturnController::class)->middleware('throttle:60,1')->name('payments.return');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('account', [AccountController::class, 'index'])->name('account');

    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist/{product:slug}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{product:slug}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    // Checkout needs a verified email.
    Route::middleware('verified')->group(function () {
        Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    });

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:code}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order:code}/pay', [OrderPaymentController::class, 'store'])->middleware('throttle:10,1')->name('orders.pay');
});
