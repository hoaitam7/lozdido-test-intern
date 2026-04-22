<?php

namespace App\Repositories\Interfaces;

interface ContractRepositoryInterface
{
    /**
     * @param  int  $householderId
     * @return mixed
     */
    public function getAll(int $householderId);

    /**
     * @param  int  $id
     * @param  int  $householderId
     * @return mixed
     */
    public function findById(int $id, int $householderId);

    /**
     * @param  array<string, mixed>  $data
     * @param  int  $householderId
     * @return mixed
     */
    public function create(array $data, int $householderId);

    /**
     * @param  int  $id
     * @param  int  $householderId
     * @return mixed
     */
    public function end(int $id, int $householderId);
}
