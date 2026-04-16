<?php

namespace App\Repositories;

use App\Models\Householder;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;

class HouseholderRepository implements HouseholderRepositoryInterface
{
    public function create(array $data)
    {
        return Householder::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password'      => $data['password'],
            'phone'         => $data['phone'] ?? null,
            'status'        => $data['status'] ?? Householder::STATUS_ACTIVE,
        ]);
    }

    public function findByEmail(string $email)
    {
        return Householder::where('email', $email)->first();
    }
}
