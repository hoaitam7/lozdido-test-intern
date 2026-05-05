<?php

namespace App\Repositories\Interfaces;

interface CustomerRepositoryInterface
{
    public function getByRoom(int $roomId, int $householderId);

    public function findById(int $id, int $householderId);

    public function findCustomerRoomId(int $customerId, int $householderId): ?int;

    public function isPhoneAvailableInRoom(?string $phone, int $roomId, ?int $ignoreCustomerId = null): bool;

    public function isEmailAvailableInRoom(?string $email, int $roomId, ?int $ignoreCustomerId = null): bool;

    public function isIdCardAvailableInRoom(?string $idCard, int $roomId, ?int $ignoreCustomerId = null): bool;

    public function create(array $data, int $householderId);

    public function update(int $id, array $data, int $householderId);

    public function delete(int $id, int $householderId, ?int $newPrimaryCustomerId = null);
}
