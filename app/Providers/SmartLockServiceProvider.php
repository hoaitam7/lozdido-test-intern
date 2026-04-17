<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Service\SmartLockFactory;
use Service\TTLockService;
use Service\TuyaService;

class SmartLockServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(TTLockService::class, function () {
            return new TTLockService(config('services.ttlock'));
        });

        $this->app->singleton(TuyaService::class, function () {
            return new TuyaService(config('services.tuya'));
        });

        $this->app->singleton(SmartLockFactory::class, function ($app) {
            return new SmartLockFactory($app);
        });
    }

    public function boot()
    {
        //
    }
}
