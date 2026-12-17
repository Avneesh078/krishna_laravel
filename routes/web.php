<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\DealerController;
use App\Http\Controllers\DealerPanelController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

// ---------- LookOn marketplace ----------

Route::controller(MarketplaceController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/products/{slug}/sellers', 'sellers')->name('sellers');
    Route::get('/brands', 'brands')->name('brands');
    Route::get('/brands/{slug}', 'brand')->name('brand');
    Route::get('/stores', 'stores')->name('stores');
    Route::get('/stores/{slug}', 'dealerStore')->name('store.page');
});

// ---------- Store ----------

Route::controller(StoreController::class)->group(function () {
    Route::get('/shop', 'shop')->name('shop');
    Route::get('/category/{slug}', 'speciality')->name('speciality');
    Route::get('/products/{slug}', 'product')->name('product');
    Route::get('/services', 'services')->name('services');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::get('/kit-builder', 'kitBuilder')->name('kit-builder');
    Route::get('/track', 'track')->middleware('throttle:30,1,track')->name('track');
    Route::get('/sitemap.xml', 'sitemap');
    Route::get('/robots.txt', 'robots');
});

// ---------- Customer panel ----------

Route::controller(AccountController::class)->group(function () {
    Route::get('/login', 'show')->name('login');
    Route::post('/login', 'login')->middleware('throttle:20,1,login');
    Route::get('/register', 'showRegister')->name('register.show');
    Route::post('/register', 'register')->middleware('throttle:10,1,register')->name('register');
    Route::post('/logout', 'logout')->name('logout');
    Route::middleware('auth:customer')->group(function () {
        Route::get('/account', 'account')->name('account');
        Route::post('/account/profile', 'updateProfile')->name('account.profile');
        Route::post('/account/password', 'updatePassword')->middleware('throttle:10,1,password')->name('account.password');
    });
});

// ---------- Dealer registration ----------

Route::get('/dealer-registration', [DealerController::class, 'show'])->name('dealer');
Route::post('/dealer-registration', [DealerController::class, 'store'])->middleware('throttle:6,1,dealer')->name('dealer.store');

// ---------- Dealer panel: approved dealers, signed in with their customer account ----------

Route::prefix('dealer')->middleware(['auth:customer', 'dealer'])->controller(DealerPanelController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dealer.panel');
    Route::get('/prices', 'prices')->name('dealer.prices');
    Route::get('/orders', 'orders')->name('dealer.orders');
    Route::post('/orders', 'order')->middleware('throttle:10,1,bulk-order')->name('dealer.orders.store');
});

Route::post('/checkout/order', [OrderController::class, 'store'])->middleware('throttle:20,1,order')->name('orders.store');
Route::get('/media/{file}', [MediaController::class, 'show'])->where('file', '[0-9a-f-]{36}\.webp');

// ---------- Admin panel ----------

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login']);

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/welcome', [Admin\AuthController::class, 'welcome'])->name('welcome');
    });

    // "admin:orders" etc.: the signed-in team member needs that section (App\Models\TeamMember::SECTIONS).
    Route::get('/', Admin\DashboardController::class)->middleware('admin:dashboard')->name('dashboard');

    Route::middleware('admin:orders')->controller(Admin\OrderController::class)->group(function () {
        Route::get('/orders', 'index')->name('orders.index');
        Route::get('/orders/export', 'export')->name('orders.export');
        Route::get('/orders/{order}', 'show')->whereNumber('order')->name('orders.show');
        Route::get('/orders/{order}/receipt', 'receipt')->whereNumber('order')->name('orders.receipt');
        Route::post('/orders/{order}/status', 'updateStatus')->whereNumber('order')->name('orders.status');
        Route::post('/orders/{order}/note', 'updateNote')->whereNumber('order')->name('orders.note');
        // Assigning work is for owners.
        Route::post('/orders/{order}/assign', 'assign')->whereNumber('order')->middleware('admin:team')->name('orders.assign');
    });

    Route::middleware('admin:invoices')->controller(Admin\InvoiceController::class)->group(function () {
        Route::get('/invoices', 'index')->name('invoices.index');
        Route::get('/invoices/new', 'create')->name('invoices.create');
        Route::get('/invoices/export', 'export')->name('invoices.export');
        Route::post('/invoices', 'store')->name('invoices.store');
        Route::get('/invoices/{invoice}', 'show')->whereNumber('invoice')->name('invoices.show');
        Route::get('/invoices/{invoice}/edit', 'edit')->whereNumber('invoice')->name('invoices.edit');
        Route::put('/invoices/{invoice}', 'update')->whereNumber('invoice')->name('invoices.update');
        Route::post('/invoices/{invoice}/cancel', 'cancel')->whereNumber('invoice')->name('invoices.cancel');
    });

    Route::middleware('admin:products')->controller(Admin\ProductController::class)->group(function () {
        Route::get('/products', 'index')->name('products.index');
        Route::get('/products/new', 'create')->name('products.create');
        Route::post('/products', 'store')->name('products.store');
        Route::get('/products/{product}', 'edit')->whereNumber('product')->name('products.edit');
        Route::put('/products/{product}', 'update')->name('products.update');
        Route::delete('/products/{product}', 'destroy')->name('products.destroy');
        Route::post('/products/{product}/quick', 'quick')->name('products.quick');
        Route::post('/products/{product}/duplicate', 'duplicate')->name('products.duplicate');
    });

    Route::middleware('admin:dealers')->controller(Admin\DealerController::class)->group(function () {
        Route::get('/dealers', 'index')->name('dealers.index');
        Route::get('/dealers/{application}', 'show')->whereNumber('application')->name('dealers.show');
        Route::post('/dealers/{application}', 'update')->whereNumber('application')->name('dealers.update');
        Route::get('/dealers/{application}/documents/{field}', 'document')->whereNumber('application')->whereIn('field', ['gst_doc', 'shop_photo'])->name('dealers.document');
    });

    Route::middleware('admin:categories')->controller(Admin\CategoryController::class)->group(function () {
        Route::get('/categories', 'index')->name('categories.index');
        Route::post('/categories', 'store')->name('categories.store');
        Route::put('/categories/{category}', 'update')->name('categories.update');
        Route::delete('/categories/{category}', 'destroy')->name('categories.destroy');
    });

    Route::middleware('admin:team')->controller(Admin\TeamController::class)->group(function () {
        Route::get('/team', 'index')->name('team.index');
        Route::get('/team/new', 'create')->name('team.create');
        Route::post('/team', 'store')->name('team.store');
        Route::get('/team/{member}', 'edit')->whereNumber('member')->name('team.edit');
        Route::put('/team/{member}', 'update')->whereNumber('member')->name('team.update');
        Route::delete('/team/{member}', 'destroy')->whereNumber('member')->name('team.destroy');
    });
});
