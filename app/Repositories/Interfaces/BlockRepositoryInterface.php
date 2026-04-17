<?php

namespace App\Repositories\Interfaces;

interface BlockRepositoryInterface
{
    public function getAll(int $householderId);

    public function findById(int $id, int $householderId);

    public function create(array $data, int $householderId);

    public function update(int $id, array $data, int $householderId);

    public function delete(int $id, int $householderId);
}
