<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');

Route::middleware(['auth:sanctum', 'customer'])->name('api.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [CustomerController::class, 'profile'])->name('profile');
    Route::get('/home', [CustomerController::class, 'home'])->name('home');
    Route::get('/summary', [CustomerController::class, 'summary'])->name('summary');
    Route::get('/supplies', [CustomerController::class, 'supplies'])->name('supplies');
    Route::put('/password', [CustomerController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password');
});
