<?php

use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products/{id}', [ShopController::class, 'show'])->whereNumber('id')->name('products.show');
Route::post('/cart/{id}', [ShopController::class, 'add'])->whereNumber('id')->name('cart.add');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])
        ->middleware('throttle:5,1')->name('login.store');

    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1,register:')->name('register.store');

    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1,password-link:')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1,password-reset:')->name('password.update');
});

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

Route::view('/admin', 'admin.index')->middleware(['auth', 'owner'])->name('admin');

Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::patch('/cart/{id}', [ShopController::class, 'update'])->whereNumber('id')->name('cart.update');

Route::post('/checkout', [OrderController::class, 'store'])->name('checkout');
Route::get('/orders/{code}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/orders', [OrderController::class, 'lookup'])->name('orders.lookup');
