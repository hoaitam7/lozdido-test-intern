<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

class CustomerRepository implements CustomerRepositoryInterface
{

    public function create(array $data)
    {
        $room = Room::find($data['room_id']);

        if (!$room || $room->status !== 'available') {
            return false;
        }

        // 2. Dùng Transaction để đảm bảo: Hoặc cả hai cùng thành công, hoặc không có gì thay đổi
        return DB::transaction(function () use ($data, $room) {
            $customer = Customer::create($data);

            $room->update(['status' => 'occupied']);

            return $customer;
        });
    }
}
