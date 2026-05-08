<?php

namespace App\Repositories;

use App\Models\Device;
use App\Models\IotConnection;
use App\Repositories\Interfaces\DeviceRepositoryInterface;

class DeviceRepository implements DeviceRepositoryInterface
{
    public function getAll(int $householderId, string $provider, ?string $status = null)
    {
        return Device::where('householder_id', $householderId)
            ->where('provider', $provider)
            ->where('status', '!=', Device::STATUS_DELETED)
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest('id')
            ->get();
    }

    public function findById(int $deviceId, int $householderId, string $provider)
    {
        return Device::where('id', $deviceId)
            ->where('householder_id', $householderId)
            ->where('provider', $provider)
            ->where('status', '!=', Device::STATUS_DELETED)
            ->first();
    }

    public function findConnection(int $householderId, string $provider): ?IotConnection
    {
        return IotConnection::where('householder_id', $householderId)
            ->where('provider', $provider)
            ->first();
    }

    public function syncDevices(int $householderId, string $provider, array $devices)
    {
        return collect($devices)->map(function ($device) use ($householderId, $provider) {
            return Device::updateOrCreate(
                [
                    'householder_id' => $householderId,
                    'provider' => $provider,
                    'lockId' => $device['lockId'],
                ],
                [
                    'device_name' => $device['device_name'],
                    'status' => Device::STATUS_ACTIVE,
                ]
            );
        })->values();
    }

    public function findByLockIds(int $householderId, string $provider, array $lockIds)
    {
        if (empty($lockIds)) {
            return collect();
        }

        return Device::where('householder_id', $householderId)
            ->where('provider', $provider)
            ->whereIn('lockId', $lockIds)
            ->where('status', '!=', Device::STATUS_DELETED)
            ->get();
    }

    public function findActiveDevice(int $deviceId, int $householderId, string $provider)
    {
        return Device::where('id', $deviceId)
            ->where('householder_id', $householderId)
            ->where('provider', $provider)
            ->where('status', Device::STATUS_ACTIVE)
            ->first();
    }

    public function assignToBlock(Device $device, int $blockId)
    {
        $device->update([
            'block_id' => $blockId,
        ]);

        return $device->fresh();
    }

    public function assignToRoom(Device $device, int $roomId)
    {
        $device->update([
            'room_id' => $roomId,
        ]);

        return $device->fresh();
    }
}
