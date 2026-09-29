<?php

use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\CategoryController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('categories/{category:slug}', [ProductController::class, 'category'])->name('categories.show');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('account', [AccountController::class, 'index'])->name('account');

    Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('wishlist/{product:slug}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('wishlist/{product:slug}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
});
