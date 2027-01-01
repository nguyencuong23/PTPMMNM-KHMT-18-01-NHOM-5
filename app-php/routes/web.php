<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RecommendationController;
use App\Http\Controllers\Admin\ShippingController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecentlyViewedController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/demo', fn () => response()->file(public_path('demo.html')))->name('demo');
Route::get('/demo/products', [DemoController::class, 'products'])->middleware('throttle:60,1');
Route::get('/demo/products/{id}', [DemoController::class, 'suggestions'])->whereNumber('id')->middleware('throttle:60,1');
Route::get('/explore-3d', [ExploreController::class, 'index'])->name('explore.3d');
Route::get('/explore-3d/related/{id}', [ExploreController::class, 'related'])->whereNumber('id')->middleware('throttle:60,1')->name('explore.related');
Route::get('/products/suggest', [HomeController::class, 'suggest'])->name('products.suggest');

Route::get('/products/{id}', [ShopController::class, 'show'])->whereNumber('id')->name('products.show');
Route::delete('/recently-viewed', [RecentlyViewedController::class, 'clear'])->name('recently-viewed.clear');
Route::get('/chatbot/history', [ChatbotController::class, 'history'])->middleware('throttle:60,1,chatbot-history:')->name('chatbot.history');
Route::post('/chatbot/messages', [ChatbotController::class, 'send'])->middleware('throttle:20,1,chatbot:')->name('chatbot.send');
Route::delete('/chatbot/history', [ChatbotController::class, 'clear'])->middleware('throttle:20,1,chatbot:')->name('chatbot.clear');
Route::middleware('auth')->group(function () {
    Route::post('/cart/{id}', [ShopController::class, 'add'])->whereNumber('id')->name('cart.add');
    Route::post('/cart/selection', [ShopController::class, 'select'])->name('cart.select');
    Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
    Route::get('/cart/suggestions', [ShopController::class, 'suggestions'])->name('cart.suggestions');
    Route::patch('/cart/{id}', [ShopController::class, 'update'])->whereNumber('id')->name('cart.update');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout/voucher', [CheckoutController::class, 'applyVoucher'])->middleware('throttle:30,1')->name('checkout.voucher');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout');
    Route::post('/orders/{code}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{code}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
    Route::get('/my-orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{code}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1,password-change:')
        ->name('profile.password');
    Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
    Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->whereNumber('address')->name('addresses.default');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{id}/toggle', [WishlistController::class, 'toggle'])->whereNumber('id')->name('wishlist.toggle');
    Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy'])->whereNumber('id')->name('wishlist.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id')->name('notifications.read');
    Route::post('/products/{id}/reviews', [ProductReviewController::class, 'store'])->whereNumber('id')->name('products.reviews.store');
    Route::put('/reviews/{review}', [ProductReviewController::class, 'update'])->whereNumber('review')->name('reviews.update');
    Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->whereNumber('review')->name('reviews.destroy');
});

Route::middleware(['auth', 'owner'])->group(function () {
    Route::get('/admin/cancellations', [OrderController::class, 'cancellations'])->name('admin.cancellations');
    Route::patch('/admin/cancellations/{id}', [OrderController::class, 'review'])->whereNumber('id')->name('admin.cancellations.review');
});

Route::get('/admin/orders', [OrderController::class, 'lookup'])->middleware(['auth', 'owner'])->name('orders.lookup');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])
        ->middleware('throttle:5,1,login:')->name('login.store');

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

Route::middleware(['auth', 'owner'])->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin');

    Route::prefix('admin')->name('admin.')->group(function () {
        require __DIR__.'/skus.php';

        Route::get('/shipping', [ShippingController::class, 'index'])->name('shipping.index');
        Route::post('/shipping', [ShippingController::class, 'store'])->name('shipping.store');
        Route::patch('/shipping/{id}', [ShippingController::class, 'update'])->whereNumber('id')->name('shipping.update');

        Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
        Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::get('/vouchers/{voucher}/edit', [VoucherController::class, 'edit'])->whereNumber('voucher')->name('vouchers.edit');
        Route::match(['put', 'patch'], '/vouchers/{voucher}', [VoucherController::class, 'update'])->whereNumber('voucher')->name('vouchers.update');
        Route::patch('/vouchers/{voucher}/toggle', [VoucherController::class, 'toggle'])->whereNumber('voucher')->name('vouchers.toggle');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->whereNumber('voucher')->name('vouchers.destroy');
        Route::get('/sales', [OrderController::class, 'sales'])->name('sales.index');
        Route::get('/sales/{code}', [OrderController::class, 'adminShow'])->name('sales.show');
        Route::patch('/sales/{code}', [OrderController::class, 'update'])->name('sales.update');

        Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
        Route::get('/recommendations/embeddings', [RecommendationController::class, 'embeddings'])->name('recommendations.embeddings');
        Route::post('/recommendations/embeddings/train', [RecommendationController::class, 'trainEmbeddings'])->name('recommendations.embeddings.train');
        Route::post('/recommendations/embeddings/threshold', [RecommendationController::class, 'updateEmbeddingThreshold'])->name('recommendations.embeddings.threshold');
        Route::get('/recommendations/embeddings/similar', [RecommendationController::class, 'similarEmbeddings'])->name('recommendations.embeddings.similar');
        Route::get('/recommendations/pair', [RecommendationController::class, 'show'])->name('recommendations.show');
        Route::get('/recommendations/progress', [RecommendationController::class, 'progress'])->name('recommendations.progress');
        Route::post('/recommendations', [RecommendationController::class, 'train'])->name('recommendations.train');
        Route::post('/recommendations/evaluate', [RecommendationController::class, 'evaluate'])->name('recommendations.evaluate');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/hide', [ProductController::class, 'hide'])->name('products.hide');
        Route::patch('/products/{product}/unhide', [ProductController::class, 'unhide'])->name('products.unhide');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/template', [InvoiceController::class, 'template'])->name('invoices.template');
        Route::get('/invoices/export', [InvoiceController::class, 'export'])->name('invoices.export');
        Route::get('/invoices/import', [InvoiceController::class, 'createImport'])->name('invoices.import');
        Route::post('/invoices/import/preview', [InvoiceController::class, 'previewImport'])->name('invoices.import.preview');
        Route::post('/invoices/import/confirm', [InvoiceController::class, 'confirmImport'])->name('invoices.import.confirm');
        Route::post('/invoices/import/reset', [InvoiceController::class, 'resetImport'])->name('invoices.import.reset');
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    });
});
