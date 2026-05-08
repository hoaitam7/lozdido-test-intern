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

    public function getAccessToken($owner): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'get_access_token',
            'payload' => $owner,
            'message' => 'TODO: define Tuya get access token flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya get access token is not implemented yet.',
            ],
        ];
    }

    public function listDevices($connection): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'list_devices',
            'payload' => $connection,
            'message' => 'TODO: define Tuya list devices flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya list devices is not implemented yet.',
            ],
            'devices' => [],
        ];
    }

    public function unlockDevice($connection, $device): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'unlock_device',
            'payload' => [
                'connection' => $connection,
                'device' => $device,
            ],
            'message' => 'TODO: define Tuya unlock device flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya unlock device is not implemented yet.',
            ],
        ];
    }

    public function lockDevice($connection, $device): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'lock_device',
            'payload' => [
                'connection' => $connection,
                'device' => $device,
            ],
            'message' => 'TODO: define Tuya lock device flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya lock device is not implemented yet.',
            ],
        ];
    }

    public function freezeKey($connection, int $keyId): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'freeze_key',
            'payload' => [
                'connection' => $connection,
                'key_id' => $keyId,
            ],
            'message' => 'TODO: define Tuya freeze key flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya freeze key is not implemented yet.',
            ],
        ];
    }

    public function unfreezeKey($connection, int $keyId): array
    {
        return [
            'provider' => 'tuya',
            'action' => 'unfreeze_key',
            'payload' => [
                'connection' => $connection,
                'key_id' => $keyId,
            ],
            'message' => 'TODO: define Tuya unfreeze key flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya unfreeze key is not implemented yet.',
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

    public function grantPasscodeAccess($customer, $device)
    {
        return [
            'provider' => 'tuya',
            'action' => 'grant_passcode_access',
            'payload' => $customer,
            'device' => $device,
            'message' => 'TODO: define Tuya passcode flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya passcode is not implemented yet.',
            ],
        ];
    }

    public function grantTemporaryPasscode($payloadSource, $device)
    {
        return [
            'provider' => 'tuya',
            'action' => 'grant_temporary_passcode',
            'payload' => $payloadSource,
            'device' => $device,
            'message' => 'TODO: define Tuya temporary passcode flow later.',
            'success' => false,
            'status_code' => 501,
            'response' => [
                'errmsg' => 'Tuya temporary passcode is not implemented yet.',
            ],
        ];
    }

    /**
     * Placeholder cho flow thu hồi quyền mở khóa bên Tuya.
     *
     * @param mixed $customer Thông tin customer cần bị thu hồi quyền.
     * @param mixed $device Thông tin thiết bị smart lock cần thu hồi quyền.
     * @return array Dữ liệu tạm thời phục vụ định nghĩa flow sau này.
     */
    public function grantCardAccess($customer, $device)
    {
        return [];
    }

    public function freezeCardAccess($customer, $device)
    {
        return [];
    }

    public function unfreezeCardAccess($customer, $device)
    {
        return [];
    }

    public function revokeAccess($customer, $device)
    {
        return [
            'provider' => 'tuya',
            'action' => 'revoke_access',
            'payload' => $customer,
            'device' => $device,
            'config' => $this->config,
        ];
    }
}
