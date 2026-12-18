<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes (Accessible to both Admin & Storekeeper)
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // All Products (Universal View & Search)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Stock Management & History
    Route::get('/inventory/stock', [StockController::class, 'index'])->name('inventory.stock');
    Route::post('/inventory/stock/adjust', [StockController::class, 'adjust'])->name('inventory.stock.adjust');
    Route::get('/inventory/history', [StockController::class, 'history'])->name('inventory.history');

    // Categories list (read-only for staff, managed by admin)
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

    // Admin-Only Product Creation & Management (Must come before {product} wildcard)
    Route::middleware('admin')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Categories Management
        Route::resource('categories', CategoryController::class)->except(['index', 'show']);

        // Users Management
        Route::resource('users', UserController::class)->except('show');
        Route::put('/users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password.update');

        // Audit Logs
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

        // Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Product Detail (Placed after create route to avoid wildcard conflict)
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
});
