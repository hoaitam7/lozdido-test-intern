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

        //user
        $this->app->bind(
            \App\Repositories\Interfaces\UserRepositoryInterface::class,
            \App\Repositories\UserRepository::class,
        );
        //room
        $this->app->bind(
            \App\Repositories\Interfaces\RoomRepositoryInterface::class,
            \App\Repositories\RoomRepository::class
        );
        //customer
        $this->app->bind(
            \App\Repositories\Interfaces\CustomerRepositoryInterface::class,
            \App\Repositories\CustomerRepository::class
        );
        //price item
        $this->app->bind(
            \App\Repositories\Interfaces\PriceItemRepositoryInterface::class,
            \App\Repositories\PriceItemRepository::class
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
