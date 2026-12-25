<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ProductController;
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
    Route::post('products/{product}/move', [ProductController::class, 'move'])->name('products.move');
    Route::post('categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('seasons', SeasonController::class)->except('show');
    Route::post('team/{member}/move', [TeamController::class, 'move'])->name('team.move');
    Route::resource('team', TeamController::class)->except('show')->parameters(['team' => 'member']);
    Route::resource('reviews', ReviewController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('content/{section}', [ContentController::class, 'edit'])->name('content.edit');
    Route::put('content/{section}', [ContentController::class, 'update'])->name('content.update');

    Route::patch('toggle/product/{product}', [ToggleController::class, 'product'])->name('toggle.product');
    Route::patch('toggle/category/{category}', [ToggleController::class, 'category'])->name('toggle.category');
    Route::patch('toggle/season/{season}', [ToggleController::class, 'season'])->name('toggle.season');
    Route::patch('toggle/product/{product}/season/{season}', [ToggleController::class, 'productSeason'])->name('toggle.product-season');
});
