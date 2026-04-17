<?php

namespace Service;

use Service\Interfaces\SmartLockInterface;

class TuyaService implements SmartLockInterface
{
    protected $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function registerHouseholder(array $data): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'register_householder',
            'payload' => $data,
            'message' => 'TODO: define Tuya householder registration flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya register householder is not implemented yet.',
            ],
        ];
    }

    public function createAccount($customer)
    {
        return [
            'provider' => 'tuya',
            'action' => 'create_account',
            'customer' => $customer,
            'message' => 'TODO: define createAccount flow for customer later.',
        ];
    }

    public function grantAccess($customer, $device)
    {
        return [
            'provider' => 'tuya',
            'action' => 'grant_access',
            'customer' => $customer,
            'device' => $device,
            'config' => $this->config,
        ];
    }

    public function revokeAccess($customer, $device)
    {
        return [
            'provider' => 'tuya',
            'action' => 'revoke_access',
            'customer' => $customer,
            'device' => $device,
            'config' => $this->config,
        ];
    }
}
