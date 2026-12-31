<?php

use App\Http\Controllers\Admin\DollarConnectDashboardController;
use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['web', 'admin'],
    'prefix' => config('app.admin_url', 'admin'),
], function () {
    Route::get('dollar-connect', [DollarConnectDashboardController::class, 'index'])
        ->name('admin.dollar-connect.index');

    Route::post('dollar-connect/sync', [DollarConnectDashboardController::class, 'sync'])
        ->name('admin.dollar-connect.sync');
});
