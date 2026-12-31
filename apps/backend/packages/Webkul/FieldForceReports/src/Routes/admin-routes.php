<?php

use Illuminate\Support\Facades\Route;
use Webkul\FieldForceReports\Http\Controllers\Admin\ProductDemoController;
use Webkul\FieldForceReports\Http\Controllers\Admin\ReportController;

Route::group(['middleware' => ['web', 'admin']], function () {
    Route::prefix('admin/product-demo')
        ->controller(ProductDemoController::class)
        ->group(function () {
            Route::get('', 'index')->name('admin.product-demo.index');
            Route::get('create', 'create')->name('admin.product-demo.create');
            Route::post('store', 'store')->name('admin.product-demo.store');
        });

    Route::prefix('admin/reports/employee')
        ->controller(ReportController::class)
        ->group(function () {
            Route::get('', 'index')->name('admin.reports.employee.index');
            Route::get('/demo', 'demoReport')->name('admin.reports.employee.demo');
            Route::get('/visits', 'visitReport')->name('admin.reports.employee.visits');
            Route::get('/performance', 'performanceReport')->name('admin.reports.employee.performance');
            Route::get('/attendance', 'attendanceReport')->name('admin.reports.employee.attendance');
            Route::get('/expense', 'expenseReport')->name('admin.reports.employee.expense');
            Route::get('/orders', 'orderReport')->name('admin.reports.employee.orders');
            Route::get('/payments', 'paymentReport')->name('admin.reports.employee.payments');
            Route::get('/tasks', 'taskReport')->name('admin.reports.employee.tasks');
            Route::get('/product-planning', 'productPlanningReport')->name('admin.reports.employee.product-planning');
            Route::get('/farmer-visits', 'farmerVisitList')->name('admin.reports.employee.farmer-visits');
            Route::get('/target-vs-achievement', 'targetVsAchievement')->name('admin.reports.employee.target-vs-achievement');
            Route::get('/top-products', 'topProductsReport')->name('admin.reports.employee.top-products');
            Route::get('/region-sales', 'regionWiseSales')->name('admin.reports.employee.region-sales');
            Route::get('/widgets', 'dashboardWidgets')->name('admin.reports.employee.widgets');
        });
});
