<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Service\SmartLockFactory;
use Service\TTLockService;
use Service\TuyaService;

class SmartLockServiceProvider extends ServiceProvider
{
    /**
     * Đăng ký các service smart lock vào container của Laravel.
     *
     * @return void
     */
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

    /**
     * Hook boot của provider, hiện chưa có logic xử lý riêng.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
