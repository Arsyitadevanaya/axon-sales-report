<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderTrendsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\FulfillmentController;
use App\Http\Controllers\OrderDetailsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SalesRepController;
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

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/order-trends', [OrderTrendsController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('order-trends');

Route::get('/payments', [PaymentController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('payment.index');

Route::get('/fulfillment', [FulfillmentController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('fulfillment.index');

    Route::middleware(['auth', 'verified'])->group(function () {
    // route lainnya...

    Route::get('/order-details', [OrderDetailsController::class, 'index'])
        ->name('order-details.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('verified')
        ->name('customer');

    Route::get('/sales-rep', [SalesRepController::class, 'index'])
        ->middleware('verified')
        ->name('sales-rep.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
