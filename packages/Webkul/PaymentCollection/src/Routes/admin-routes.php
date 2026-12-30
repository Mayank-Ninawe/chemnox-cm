<?php

use Illuminate\Support\Facades\Route;
use Webkul\PaymentCollection\Http\Controllers\Admin\PaymentController;

Route::group(['middleware' => ['web', 'admin']], function () {

    Route::prefix('admin/payments')
        ->controller(PaymentController::class)
        ->group(function () {

            Route::get('', 'index')
                ->name('admin.payments.index');

            Route::get('/create', 'create')
                ->name('admin.payments.create');

            Route::post('/store', 'store')
                ->name('admin.payments.store');

            Route::get('/ledger/{shopId}', 'dealerLedger')
                ->name('admin.payments.ledger');
        });
});
