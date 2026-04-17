<?php

namespace Service;

use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Service\Interfaces\SmartLockInterface;

class SmartLockFactory
{
    protected $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public static function make(string $deviceType): SmartLockInterface
    {
        return app(self::class)->resolve($deviceType);
    }

    public function resolve(string $deviceType): SmartLockInterface
    {
        $serviceClass = config("smartlock.drivers.{$deviceType}");

        if (!$serviceClass) {
            throw new InvalidArgumentException("Unsupported smart lock driver [{$deviceType}].");
        }

        $service = $this->app->make($serviceClass);

        if (!$service instanceof SmartLockInterface) {
            throw new InvalidArgumentException("Driver [{$deviceType}] must implement SmartLockInterface.");
        }

        return $service;
    }
}
