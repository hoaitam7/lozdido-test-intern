<?php

namespace App\Repositories\Interfaces;

use App\Models\IotConnection;

interface DeviceRepositoryInterface
{
    public function getAll(int $householderId, string $provider, ?string $status = null);

    public function findConnection(int $householderId, string $provider): ?IotConnection;

    public function syncDevices(int $householderId, string $provider, array $devices);

    public function assignToBlock(int $deviceId, int $householderId, string $provider, int $blockId);
}
