<?php

namespace Webkul\FieldForceReports\Providers;

use Illuminate\Support\ServiceProvider;

class FieldForceReportsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'fieldforcereports');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'fieldforcereports');

        $this->loadRoutesFrom(__DIR__.'/../Routes/admin-routes.php');

        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/menu.php',
            'menu.admin'
        );
    }

    public function register()
    {
        $this->mergeConfigFrom(
            dirname(__DIR__).'/Config/acl.php',
            'acl'
        );
    }
}
