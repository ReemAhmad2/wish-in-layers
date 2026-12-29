<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerOrderController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RateController;
use App\Http\Controllers\Admin\ReorderController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SeasonController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\ToggleController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/about', [SiteController::class, 'about'])->name('about');
// روابط الموقع القديم
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/about.html', '/about');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'show'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/products')->name('home');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('password', [AuthController::class, 'editPassword'])->name('password');
    Route::put('password', [AuthController::class, 'updatePassword']);

    Route::get('products/home', [ProductController::class, 'home'])->name('products.home');
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('seasons', SeasonController::class)->except('show');
    Route::resource('team', TeamController::class)->except('show')->parameters(['team' => 'member']);
    Route::resource('reviews', ReviewController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('customers', CustomerController::class)->except('show');
    Route::get('customers/{customer}/photo', [CustomerController::class, 'photo'])->name('customers.photo');
    Route::get('orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [CustomerOrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [CustomerOrderController::class, 'add'])->name('orders.add');
    Route::post('orders/{order}/entries', [AccountController::class, 'storeForOrder'])->name('orders.entries');
    Route::post('customers/{customer}/orders', [CustomerOrderController::class, 'store'])->name('orders.store');
    Route::put('orders/{order}', [CustomerOrderController::class, 'update'])->name('orders.update');
    Route::delete('orders/{order}', [CustomerOrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('orders/{order}/photo', [CustomerOrderController::class, 'photo'])->name('orders.photo');

    Route::put('accounts/entries/{entry}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('accounts/entries/{entry}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('partner', [PartnerController::class, 'store'])->name('partner.store');
    Route::delete('partner/{share}', [PartnerController::class, 'destroy'])->name('partner.destroy');
    Route::get('rate', [RateController::class, 'edit'])->name('rate');
    Route::put('rate', [RateController::class, 'update']);
    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', [AccountController::class, 'report'])->name('report');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::get('receivables', [AccountController::class, 'receivables'])->name('receivables');
        Route::get('partner', [PartnerController::class, 'index'])->name('partner');
        Route::get('{type}', [AccountController::class, 'entriesPage'])->whereIn('type', ['expense', 'payroll', 'refund'])->name('entries');
        // الروابط القديمة، لما كان لكل عملة صفحة
        Route::redirect('usd', '/admin/accounts');
        Route::redirect('lbp', '/admin/accounts');
    });

    Route::get('content/{section}', [ContentController::class, 'edit'])->name('content.edit');
    Route::put('content/{section}', [ContentController::class, 'update'])->name('content.update');

    Route::patch('reorder/{type}', ReorderController::class)->name('reorder');
    Route::patch('toggle/product/{product}', [ToggleController::class, 'product'])->name('toggle.product');
    Route::patch('toggle/category/{category}', [ToggleController::class, 'category'])->name('toggle.category');
    Route::patch('toggle/season/{season}', [ToggleController::class, 'season'])->name('toggle.season');
    Route::patch('toggle/product/{product}/season/{season}', [ToggleController::class, 'productSeason'])->name('toggle.product-season');
});
