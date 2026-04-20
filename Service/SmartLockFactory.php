<?php

namespace Service;

use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Service\Interfaces\SmartLockInterface;

class SmartLockFactory
{
    protected $app;

    /**
     * Khởi tạo factory với container Laravel để resolve service theo cấu hình.
     *
     * @param Application $app Container của Laravel dùng để tạo instance service.
     * @return void
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Lấy ra service smart lock tương ứng với provider truyền vào.
     *
     * @param string $deviceType Tên provider hoặc driver như ttlock, tuya.
     * @return SmartLockInterface Service tương ứng đã được resolve từ container.
     */
    public static function make(string $deviceType): SmartLockInterface
    {
        return app(self::class)->resolve($deviceType);
    }

    /**
     * Resolve service từ file config và kiểm tra service đó có implement đúng interface hay không.
     *
     * @param string $deviceType Tên provider hoặc driver như ttlock, tuya.
     * @return SmartLockInterface Service hợp lệ theo chuẩn SmartLockInterface.
     */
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
