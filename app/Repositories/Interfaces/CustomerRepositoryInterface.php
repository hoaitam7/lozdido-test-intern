<?php

namespace App\Repositories\Interfaces;

interface CustomerRepositoryInterface
{
    public function getByRoom(int $roomId, int $householderId);

    public function findById(int $id, int $householderId);

    public function create(array $data, int $householderId);

    public function update(int $id, array $data, int $householderId);

    public function delete(int $id, int $householderId);
}
