<?php

namespace App\Repositories\Interfaces;

use App\Models\Householder;

interface HouseholderRepositoryInterface
{
    public function create(array $data): Householder;
    public function findByEmail(string $email): ?Householder;
}
