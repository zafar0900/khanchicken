<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CustomerAnalyticsController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerPaymentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DataResetController;
use App\Http\Controllers\Admin\SupplyController;
use App\Http\Controllers\Admin\SupplyItemController;
use App\Http\Controllers\Admin\SupplyPaymentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Frontend\CustomerController as FrontCustomerController;
use App\Http\Controllers\Frontend\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/customers', [FrontCustomerController::class, 'index'])->name('customers');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::delete('/data', [DataResetController::class, 'destroy'])->name('data.destroy');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::post('/customers/{customer}/payments', [CustomerPaymentController::class, 'store'])->name('customers.payments.store');
    Route::get('/customers/{customer}/analytics', [CustomerAnalyticsController::class, 'show'])->name('customers.analytics');

    Route::get('/supplies', [SupplyController::class, 'index'])->name('supplies.index');
    Route::post('/supplies', [SupplyController::class, 'store'])->name('supplies.store');
    Route::get('/supplies/{supply}', [SupplyController::class, 'show'])->name('supplies.show');
    Route::put('/supplies/{supply}', [SupplyController::class, 'update'])->name('supplies.update');
    Route::delete('/supplies/{supply}', [SupplyController::class, 'destroy'])->name('supplies.destroy');
    Route::put('/supplies/{supply}/expire', [SupplyController::class, 'expire'])->name('supplies.expire');

    Route::put('/supply-items/{item}/mark-paid', [SupplyPaymentController::class, 'markPaid'])->name('supply-items.mark-paid');
    Route::put('/supply-items/{item}/paid', [SupplyPaymentController::class, 'update'])->name('supply-items.paid');

    Route::scopeBindings()->group(function () {
        Route::get('/supplies/{supply}/customers', [SupplyItemController::class, 'customers'])->name('supplies.customers');
        Route::post('/supplies/{supply}/items', [SupplyItemController::class, 'store'])->name('supplies.items.store');
        Route::put('/supplies/{supply}/items/{item}', [SupplyItemController::class, 'update'])->name('supplies.items.update');
        Route::delete('/supplies/{supply}/items/{item}', [SupplyItemController::class, 'destroy'])->name('supplies.items.destroy');
    });

    Route::get('/change-password', [AuthController::class, 'showAdminChangePassword'])->name('password.edit');
    Route::put('/change-password', [AuthController::class, 'adminChangePassword'])->name('password.update');
});
