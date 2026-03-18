<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Models\Room;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function create(array $data)
    {
        $room = Room::find($data['room_id']);
        // if (!$room) {
        //     throw new \Exception("Phòng không tồn tại hoặc đã bị xóa.");
        // }
        // if ($room->status !== 'available') {
        //     throw new \Exception("Phòng này hiện không còn trống để cho thuê.");
        // }
        if (!$room || $room->status !== 'available') {
            return false;
        }
        return Customer::create($data);
    }
}
