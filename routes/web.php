<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\LabelInventoryController;
use App\Http\Controllers\ProfileController;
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
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])
    ->prefix('labels')
    ->name('labels.')
    ->group(function () {
        Route::get('/', [LabelInventoryController::class, 'index'])->name('index');
        Route::get('/reconciliation-report', [LabelInventoryController::class, 'reconciliationReport'])->name('report');
        Route::get('/monthly-cost-report', [LabelInventoryController::class, 'monthlyCostReport'])
            ->middleware('role:admin')
            ->name('monthly-report');
        Route::post('/items', [LabelInventoryController::class, 'storeItem'])->name('items.store');
        Route::patch('/items/{labelItem}/threshold', [LabelInventoryController::class, 'updateItemThreshold'])->name('items.threshold.update');
        Route::patch('/items/{labelItem}/cost', [LabelInventoryController::class, 'updateItemCost'])->name('items.cost.update');
        Route::post('/work-orders', [LabelInventoryController::class, 'storeWorkOrder'])->name('work-orders.store');
        Route::get('/work-orders/{workOrder}', [LabelInventoryController::class, 'showWorkOrder'])->name('work-orders.show');
        Route::patch('/work-orders/{workOrder}/close', [LabelInventoryController::class, 'closeWorkOrder'])->name('work-orders.close');
        Route::patch('/work-orders/{workOrder}/reopen', [LabelInventoryController::class, 'reopenWorkOrder'])->name('work-orders.reopen');
        Route::post('/receive', [LabelInventoryController::class, 'receive'])->name('receive.store');
        Route::post('/checkout', [LabelInventoryController::class, 'checkout'])->name('checkout.store');
        Route::post('/return', [LabelInventoryController::class, 'returnToInventory'])->name('return.store');
        Route::post('/adjust', [LabelInventoryController::class, 'adjust'])->name('adjust.store');
        Route::post('/cycle-count', [LabelInventoryController::class, 'cycleCount'])->name('cycle-count.store');
    });

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/users', UserController::class)->name('users.index');
        Route::get('/roles', RoleController::class)->name('roles.index');
    });

require __DIR__.'/auth.php';
