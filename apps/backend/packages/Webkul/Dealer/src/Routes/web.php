<?php

use Illuminate\Support\Facades\Route;
use Webkul\Dealer\Http\Controllers\AuthController;
use Webkul\Dealer\Http\Controllers\DashboardController;
use Webkul\Dealer\Http\Controllers\OrderController;

Route::prefix('dealer')
    ->middleware(['web'])
    ->group(function () {

        Route::get('/login', [AuthController::class, 'showLoginForm'])
            ->name('dealer.login');

        Route::post('/login', [AuthController::class, 'login']);

        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('dealer.logout')
            ->middleware('auth:dealer');
    });

Route::prefix('dealer')
    ->middleware(['web', 'auth:dealer'])
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dealer.dashboard');

        Route::get('/orders', [OrderController::class, 'index'])
            ->name('dealer.orders.index');

        Route::get('/orders/{id}', [OrderController::class, 'show'])
            ->name('dealer.orders.show');
    });
