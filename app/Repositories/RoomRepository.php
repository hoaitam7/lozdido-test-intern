<?php

namespace App\Repositories;

use App\Models\Block;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Room;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Support\Facades\DB;

class RoomRepository implements RoomRepositoryInterface
{
    public function getAll(int $householderId, ?int $blockId = null)
    {
        $query = Room::with('block')
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED);

        if ($blockId) {
            $query->where('block_id', $blockId);
        }

        return $query->latest('id')->get();
    }

    public function findById(int $id, int $householderId)
    {
        return Room::with('block')
            ->where('id', $id)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->first();
    }

    public function findByIdWithCustomersAndDevices(int $id, int $householderId)
    {
        return Room::with([
            'block',
            'customers' => function ($query) {
                $query->where('status', '!=', Customer::STATUS_DELETED)
                    ->latest('id');
            },
            'devices' => function ($query) {
                $query->where('status', '!=', Device::STATUS_DELETED)
                    ->latest('id');
            },
        ])
            ->where('id', $id)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->first();
    }

    public function existsActiveForHouseholder(int $roomId, int $householderId): bool
    {
        return Room::where('id', $roomId)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->exists();
    }

    public function findRoomBlockId(int $roomId, int $householderId): ?int
    {
        return Room::where('id', $roomId)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->value('block_id');
    }

    public function isRoomNumberAvailable(int $blockId, string $roomNumber, ?int $ignoreRoomId = null): bool
    {
        return !Room::where('block_id', $blockId)
            ->where('room_number', $roomNumber)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->when($ignoreRoomId, function ($query) use ($ignoreRoomId) {
                $query->where('id', '!=', $ignoreRoomId);
            })
            ->exists();
    }

    public function create(array $data, int $householderId)
    {
        $block = Block::where('id', $data['block_id'])
            ->where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->firstOrFail();

        $room = Room::create([
            'block_id' => $block->id,
            'householder_id' => $householderId,
            'room_number' => $data['room_number'],
            'floor' => $data['floor'] ?? null,
            'area' => $data['area'] ?? null,
            'price' => $data['price'] ?? null,
            'status' => $data['status'] ?? Room::STATUS_AVAILABLE,
            'limit' => $data['limit'] ?? null,
        ]);

        return $room->load('block');
    }

    public function createMany(int $blockId, array $rooms, int $householderId)
    {
        $block = Block::where('id', $blockId)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Block::STATUS_DELETED)
            ->firstOrFail();

        return DB::transaction(function () use ($block, $rooms, $householderId) {
            $createdRooms = [];

            foreach ($rooms as $roomData) {
                $createdRooms[] = Room::create([
                    'block_id' => $block->id,
                    'householder_id' => $householderId,
                    'room_number' => $roomData['room_number'],
                    'floor' => $roomData['floor'] ?? null,
                    'area' => $roomData['area'] ?? null,
                    'price' => $roomData['price'] ?? null,
                    'status' => $roomData['status'] ?? Room::STATUS_AVAILABLE,
                    'limit' => $roomData['limit'] ?? null,
                ]);
            }

            return Room::with('block')
                ->whereIn('id', collect($createdRooms)->pluck('id'))
                ->orderBy('id')
                ->get();
        });
    }

    public function update(int $id, array $data, int $householderId)
    {
        $room = $this->findById($id, $householderId);

        if (!$room) {
            return null;
        }

        if (isset($data['block_id'])) {
            Block::where('id', $data['block_id'])
                ->where('householder_id', $householderId)
                ->where('status', '!=', Block::STATUS_DELETED)
                ->firstOrFail();
        }

        $room->update($data);

        return $room->fresh('block');
    }

    public function delete(int $id, int $householderId)
    {
        $room = $this->findById($id, $householderId);

        if (!$room) {
            return false;
        }

        $room->update([
            'status' => Room::STATUS_DELETED,
        ]);

        return true;
    }
}
