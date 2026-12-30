<?php

use Illuminate\Support\Facades\Route;
use Webkul\ProductTraceability\Http\Controllers\Admin\ProductBatchController;

Route::group([
    'middleware' => ['web', 'admin'],
], function () {

    Route::prefix('admin/catalog/product-batches')
        ->controller(ProductBatchController::class)
        ->group(function () {

            Route::get('', 'index')
                ->name('admin.product-batches.index');

            Route::get('/create', 'create')
                ->name('admin.product-batches.create');

            Route::post('/store', 'store')
                ->name('admin.product-batches.store');

            Route::get('/edit/{id}', 'edit')
                ->name('admin.product-batches.edit');

            Route::post('/update/{id}', 'update')
                ->name('admin.product-batches.update');

            Route::delete('/delete/{id}', 'destroy')
                ->name('admin.product-batches.delete');

            Route::get('/qr/{id}/view', 'viewQr')
                ->name('admin.product-batches.qr.view');

            Route::get('/qr/{id}', 'downloadQr')
                ->name('admin.product-batches.qr');

            Route::get('/import', 'import')
                ->name('admin.product-batches.import');

            Route::post('/import', 'importStore')
                ->name('admin.product-batches.import.store');
        });
});
