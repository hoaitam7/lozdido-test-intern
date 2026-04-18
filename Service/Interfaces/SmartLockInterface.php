<?php

namespace Service\Interfaces;

interface SmartLockInterface
{
    public function registerHouseholder(array $data): array;

    public function createAccount($customer);

    public function grantAccess($customer, $device);

    public function revokeAccess($customer, $device);
}
