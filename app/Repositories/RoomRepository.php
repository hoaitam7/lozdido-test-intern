<?php

namespace App\Repositories;

use App\Models\Room;
use App\Repositories\Interfaces\RoomRepositoryInterface;

class RoomRepository implements RoomRepositoryInterface
{
    // public function findWithDetails(int $id)
    // {
    //     return Room::with(['customers', 'priceItems'])->where('id', $id)
    //         ->where('status', '!=', Room::STATUS_DELETED)->first();
    // }
    // public function create(array $data)
    // {
    //     $room = Room::create($data);

    //     if (!empty($data['price_items'])) {
    //         $room->priceItems()->attach($data['price_items']);
    //     }
    //     return $room->load('priceItems');
    // }

    // public function assignPriceItems(int $id, array $priceItemIds)
    // {
    //     $room = Room::findOrFail($id);

    //     if ($room->status === Room::STATUS_DELETED) {
    //         return null;
    //     }

    //     if ($room->status !== Room::STATUS_OCCUPIED) {
    //         return false;
    //     }

    //     if (!empty($priceItemIds)) {
    //         $room->priceItems()->syncWithoutDetaching($priceItemIds);
    //     }
    //     return $room->load('priceItems');
    // }

    // public function removePriceItems(int $id, array $priceItemIds)
    // {
    //     $room = Room::findOrFail($id);

    //     if ($room->status === Room::STATUS_DELETED) {
    //         return null;
    //     }

    //     if ($room->status !== Room::STATUS_OCCUPIED) {
    //         return false;
    //     }

    //     if (!empty($priceItemIds)) {
    //         $room->priceItems()->detach($priceItemIds);
    //     }

    //     return $room->load('priceItems');
    // }

    // public function delete(int $id)
    // {
    //     $room = Room::findOrFail($id);
    //     if ($room->status === Room::STATUS_DELETED) {
    //         return false;
    //     }
    //     $room->update([
    //         'status' => Room::STATUS_DELETED
    //     ]);
    //     return true;
    // }
}
