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

        if (!$room || $room->status !== Room::STATUS_AVAILABLE) {
            return false;
        }
        return DB::transaction(function () use ($data, $room) {
            $customer = Customer::create($data);
            $room->update(['status' => Room::STATUS_OCCUPIED]);
            return $customer;
        });
    }
}
