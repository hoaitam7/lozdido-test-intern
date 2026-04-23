<?php

namespace App\Repositories\Interfaces;

use App\Models\Device;
use App\Models\IotConnection;

interface DeviceRepositoryInterface
{
    public function getAll(int $householderId, string $provider, ?string $status = null);

    public function findById(int $deviceId, int $householderId, string $provider);

    public function findConnection(int $householderId, string $provider): ?IotConnection;

    public function syncDevices(int $householderId, string $provider, array $devices);

    public function findActiveDevice(int $deviceId, int $householderId, string $provider);

    public function assignToBlock(int $deviceId, int $householderId, string $provider, int $blockId);
    public function assignToBlock(Device $device, int $blockId);

    public function assignToRoom(Device $device, int $roomId);
}
