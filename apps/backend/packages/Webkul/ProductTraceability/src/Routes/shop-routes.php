<?php

use Illuminate\Support\Facades\Route;
use Webkul\ProductTraceability\Http\Controllers\Shop\ProductInformationController;

Route::group([
    'middleware' => ['web'],
], function () {

    Route::get('/product-information', [ProductInformationController::class, 'index'])
        ->name('shop.product-information');
});
