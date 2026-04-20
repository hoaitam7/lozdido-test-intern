<?php

return [
    'default' => env('SMARTLOCK_DEFAULT', 'ttlock'),

    'drivers' => [
        'ttlock' => Service\TTLockService::class,
        'tuya' => Service\TuyaService::class,
    ],
];
