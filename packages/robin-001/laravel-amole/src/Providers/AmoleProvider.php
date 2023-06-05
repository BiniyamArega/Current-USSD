<?php

namespace Robin001\LaravelAmole\Providers;

use Illuminate\Support\ServiceProvider;

class AmoleProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/amole.php' => config_path('amole.php'),
        ]);
    }
}
