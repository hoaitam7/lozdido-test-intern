<?php

namespace App\Providers;

use App\Events\CustomerEkeyRequested;
use App\Events\CustomerCardRequested;
use App\Events\SmartLockAccessRevocationRequested;
use App\Listeners\DeleteSmartLockAccessListener;
use App\Listeners\SendCustomerCardListener;
use App\Listeners\SendCustomerEkeyListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        CustomerEkeyRequested::class => [
            SendCustomerEkeyListener::class,
        ],
        CustomerCardRequested::class => [
            SendCustomerCardListener::class,
        ],
        SmartLockAccessRevocationRequested::class => [
            DeleteSmartLockAccessListener::class,
        ],
    ];

    public function boot()
    {
        parent::boot();
    }
}
