<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {

        //room
        // $this->app->bind(
        //     \App\Repositories\Interfaces\RoomRepositoryInterface::class,
        //     \App\Repositories\RoomRepository::class
        // );
        //customer
        // $this->app->bind(
        //     \App\Repositories\Interfaces\CustomerRepositoryInterface::class,
        //     \App\Repositories\CustomerRepository::class
        // );

        $this->app->bind(
            \App\Repositories\Interfaces\HouseholderRepositoryInterface::class,
            \App\Repositories\HouseholderRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\BlockRepositoryInterface::class,
            \App\Repositories\BlockRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\RoomRepositoryInterface::class,
            \App\Repositories\RoomRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\CustomerRepositoryInterface::class,
            \App\Repositories\CustomerRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\ContractRepositoryInterface::class,
            \App\Repositories\ContractRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\DeviceRepositoryInterface::class,
            \App\Repositories\DeviceRepository::class
        );
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
