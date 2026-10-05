<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductLineController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VendorController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('verified')
        ->name('customer');
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('verified')
        ->name('product');
    Route::get('/product-lines', [ProductLineController::class, 'index'])
        ->middleware('verified')
        ->name('product-line');
    Route::get('/vendors', [VendorController::class, 'index'])
        ->middleware('verified')
        ->name('vendor');
    Route::get('/inventory', [InventoryController::class, 'index'])
        ->middleware('verified')
        ->name('inventory');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
