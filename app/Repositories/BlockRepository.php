<?php

namespace App\Repositories;

use App\Models\Block;
use App\Models\Device;
use App\Models\Room;
use App\Repositories\Interfaces\BlockRepositoryInterface;

class BlockRepository implements BlockRepositoryInterface
{
    public function getAll(int $householderId)
    {
        return Block::where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->latest('id')
            ->get();
    }

    public function findById(int $id, int $householderId)
    {
        return Block::where('id', $id)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->first();
    }

    public function findByIdWithRoomsAndDevices(int $id, int $householderId)
    {
        return Block::with([
            'devices' => function ($query) {
                $query->where('status', '!=', Device::STATUS_DELETED)
                    ->latest('id');
            },
            'rooms' => function ($query) {
                $query->where('status', '!=', Room::STATUS_DELETED)
                    ->latest('id');
            },
            'rooms.devices' => function ($query) {
                $query->where('status', '!=', Device::STATUS_DELETED)
                    ->latest('id');
            },
        ])
            ->where('id', $id)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->first();
    }

    public function existsActiveForHouseholder(int $blockId, int $householderId): bool
    {
        return Block::where('id', $blockId)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->exists();
    }

    public function create(array $data, int $householderId)
    {
        return Block::create([
            'householder_id' => $householderId,
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? Block::STATUS_ACTIVE,
        ]);
    }

    public function update(int $id, array $data, int $householderId)
    {
        $block = $this->findById($id, $householderId);

        if (!$block) {
            return null;
        }

        $block->update($data);

        return $block->fresh();
    }

    public function delete(int $id, int $householderId)
    {
        $block = $this->findById($id, $householderId);

        if (!$block) {
            return false;
        }

        $block->update([
            'status' => Block::STATUS_DELETED,
        ]);

        return true;
    }
}
