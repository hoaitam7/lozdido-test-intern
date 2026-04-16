<?php

namespace App\Repositories\Interfaces;

interface HouseholderRepositoryInterface
{
    public function create(array $data);
    public function findByEmail(string $email);
}
