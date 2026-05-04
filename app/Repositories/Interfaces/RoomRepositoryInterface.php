<?php

namespace App\Repositories\Interfaces;

interface RoomRepositoryInterface
{
    public function getAll(int $householderId, ?int $blockId = null);

    public function findById(int $id, int $householderId);

    public function findByIdWithCustomersAndDevices(int $id, int $householderId);

    public function existsActiveForHouseholder(int $roomId, int $householderId): bool;

    public function findRoomBlockId(int $roomId, int $householderId): ?int;

    public function isRoomNumberAvailable(int $blockId, string $roomNumber, ?int $ignoreRoomId = null): bool;

    public function create(array $data, int $householderId);

    public function createMany(int $blockId, array $rooms, int $householderId);

    public function update(int $id, array $data, int $householderId);

    public function delete(int $id, int $householderId);
}
