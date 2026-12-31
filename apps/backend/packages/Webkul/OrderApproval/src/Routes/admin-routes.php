<?php

use Illuminate\Support\Facades\Route;
use Webkul\OrderApproval\Http\Controllers\Admin\OrderApprovalController;

Route::group(['middleware' => ['web', 'admin']], function () {

    Route::prefix('admin/order-approval')
        ->controller(OrderApprovalController::class)
        ->group(function () {

            Route::get('', 'index')
                ->name('admin.order-approval.index');

            Route::get('/view/{id}', 'view')
                ->name('admin.order-approval.view');

            Route::post('/approve/{id}', 'approve')
                ->name('admin.order-approval.approve');

            Route::post('/reject/{id}', 'reject')
                ->name('admin.order-approval.reject');
        });
});
