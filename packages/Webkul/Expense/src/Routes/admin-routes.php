<?php

use Illuminate\Support\Facades\Route;
use Webkul\Expense\Http\Controllers\Admin\ExpenseController;

Route::group([
    'middleware' => ['web', 'admin'],
], function () {

    Route::prefix('admin/expense')
        ->controller(ExpenseController::class)
        ->group(function () {

            Route::get('', 'index')
                ->name('admin.expense.index');

            Route::get('/create', 'create')
                ->name('admin.expense.create');

            Route::post('/store', 'store')
                ->name('admin.expense.store');

            Route::get('/edit/{id}', 'edit')
                ->name('admin.expense.edit');

            Route::post('/update/{id}', 'update')
                ->name('admin.expense.update');

            Route::post('/status/{id}', 'updateStatus')
                ->name('admin.expense.status');

            Route::delete('/delete/{id}', 'destroy')
                ->name('admin.expense.delete');

            Route::get('/approve/{id}', 'approve')
                ->name('admin.expense.approve');

            Route::post('/reject/{id}', 'reject')
                ->name('admin.expense.reject');
        });
});
