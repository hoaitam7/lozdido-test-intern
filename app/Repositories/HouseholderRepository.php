<?php

namespace App\Repositories;

use App\Models\Householder;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;

class HouseholderRepository implements HouseholderRepositoryInterface
{
    public function create(array $data): Householder
    {
        return Householder::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password'      => $data['password'],
            'phone'         => $data['phone'] ?? null,
            'status'        => $data['status'] ?? Householder::STATUS_ACTIVE,
        ]);
    }

    public function findByEmail(string $email): ?Householder
    {
        return Householder::where('email', $email)->first();
    }

    public function updateSmartLockAccount(int $householderId, array $smartLockAccount): Householder
    {
        $householder = Householder::findOrFail($householderId);

        $householder->update([
            'smartlock_account' => $smartLockAccount,
        ]);

        return $householder->fresh();
    }
}
