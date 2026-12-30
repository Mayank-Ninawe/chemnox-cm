<?php

namespace Webkul\Notification\Providers;

use Illuminate\Support\ServiceProvider;
use Webkul\Notification\Console\SendReminders;

class NotificationServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->app->register(EventServiceProvider::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                SendReminders::class,
            ]);
        }
    }
}
