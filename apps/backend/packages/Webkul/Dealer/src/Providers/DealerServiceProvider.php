<?php

namespace Webkul\Dealer\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;

class DealerServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'dealer');

        $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
    }

    public function register()
    {
        $this->app->config->set('auth.guards.dealer', [
            'driver' => 'session',
            'provider' => 'dealers',
        ]);

        $this->app->config->set('auth.providers.dealers', [
            'driver' => 'eloquent',
            'model' => \Webkul\Dealer\Models\Dealer::class,
        ]);
    }
}
