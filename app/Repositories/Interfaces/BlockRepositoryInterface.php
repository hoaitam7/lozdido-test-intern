<?php

namespace App\Repositories\Interfaces;

interface BlockRepositoryInterface
{
    public function getAll(int $householderId);

    public function findById(int $id, int $householderId);

    public function findByIdWithRoomsAndDevices(int $id, int $householderId);


    ///Kiểm tra block có tồn tại và thuộc về chủ trọ đang đăng nhập hay không.
    public function existsActiveForHouseholder(int $blockId, int $householderId): bool;

    public function create(array $data, int $householderId);

    public function update(int $id, array $data, int $householderId);

    public function delete(int $id, int $householderId);
}
