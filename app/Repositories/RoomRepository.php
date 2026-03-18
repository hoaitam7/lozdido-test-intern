<?php

namespace App\Repositories;

use App\Models\Room;
use App\Repositories\Interfaces\RoomRepositoryInterface;

class RoomRepository implements RoomRepositoryInterface
{
    public function findWithDetails(int $id)
    {
        return Room::with(['customers', 'priceItems'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $room = Room::create($data);

        if (!empty($data['price_items'])) {
            $room->priceItems()->attach($data['price_items']);
        }
        return $room->load('priceItems');
    }

    public function delete(int $id)
    {
        $room = Room::findOrFail($id);
        if ($room->status === 'deleted') {
            return false;
        }
        return $room->update([
            'status' => 'deleted'
        ]);
    }
}
