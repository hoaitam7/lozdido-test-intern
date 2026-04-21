<?php

namespace App\Repositories\Interfaces;

interface ContractRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @param  int  $householderId
     * @return mixed
     */
    public function create(array $data, int $householderId);
}
