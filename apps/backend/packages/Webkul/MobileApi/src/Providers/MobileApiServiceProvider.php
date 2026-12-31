<?php

namespace Webkul\MobileApi\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class MobileApiServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Route::middleware(['api'])
            ->prefix('api/v1')
            ->group(__DIR__.'/../../routes/api.php');
    }

    public function register() {}
}
