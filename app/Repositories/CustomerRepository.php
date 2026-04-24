<?php

namespace App\Repositories;

use App\Events\CustomerEkeyRequested;
use App\Events\SmartLockAccessRevocationRequested;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Room;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function getByRoom(int $roomId, int $householderId)
    {
        $this->findRoom($roomId, $householderId);

        return Customer::with('room')
            ->where('room_id', $roomId)
            ->where('status', '!=', Customer::STATUS_DELETED)
            ->latest('id')
            ->get();
    }

    public function findById(int $id, int $householderId)
    {
        return Customer::with(['room', 'contract'])
            ->where('status', '!=', Customer::STATUS_DELETED)
            ->whereHas('room', function ($query) use ($householderId) {
                $query->where('householder_id', $householderId)
                    ->where('status', '!=', Room::STATUS_DELETED);
            })
            ->find($id);
    }

    public function findCustomerRoomId(int $customerId, int $householderId): ?int
    {
        $customer = $this->findById($customerId, $householderId);

        return $customer ? $customer->room_id : null;
    }

    public function isPhoneAvailableInRoom(?string $phone, int $roomId, ?int $ignoreCustomerId = null): bool
    {
        if (!$phone) {
            return true;
        }

        return $this->isUniqueValueInRoom('phone', $phone, $roomId, $ignoreCustomerId);
    }

    public function isEmailAvailableInRoom(?string $email, int $roomId, ?int $ignoreCustomerId = null): bool
    {
        if (!$email) {
            return true;
        }

        return $this->isUniqueValueInRoom('email', $email, $roomId, $ignoreCustomerId);
    }

    public function isIdCardAvailableInRoom(?string $idCard, int $roomId, ?int $ignoreCustomerId = null): bool
    {
        if (!$idCard) {
            return true;
        }

        return $this->isUniqueValueInRoom('id_card', $idCard, $roomId, $ignoreCustomerId);
    }

    public function create(array $data, int $householderId)
    {
        $room = $this->findRoom((int) $data['room_id'], $householderId);
        $this->ensureRoomHasCapacity($room, null);
        $grantSmartLockAccess = $data['grant_smart_lock_access'] ?? true;

        $customer = DB::transaction(function () use ($data, $room) {
            $activeContract = Contract::where('room_id', $room->id)
                ->where('status', Contract::STATUS_ACTIVE)
                ->latest('id')
                ->first();

            $customer = Customer::create([
                'room_id' => $data['room_id'],
                'contract_id' => $activeContract ? $activeContract->id : null,
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'id_card' => $data['id_card'] ?? null,
                'address' => $data['address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $data['status'] ?? Customer::STATUS_ACTIVE,
            ]);

            if ($room->status !== Room::STATUS_OCCUPIED) {
                $room->update(['status' => Room::STATUS_OCCUPIED]);
            }

            return $customer->load(['room', 'contract']);
        });

        if ($grantSmartLockAccess && $customer->contract) {
            event(new CustomerEkeyRequested($customer, 'ttlock', $customer->contract));
        }

        return $customer;
    }

    public function update(int $id, array $data, int $householderId)
    {
        $customer = $this->findById($id, $householderId);

        if (!$customer) {
            return null;
        }

        $customer->update($data);

        return $customer->fresh('room');
    }

    public function delete(int $id, int $householderId)
    {
        $customer = $this->findById($id, $householderId);

        if (!$customer) {
            return false;
        }

        $hasActiveContract = Contract::where('status', Contract::STATUS_ACTIVE)
            ->where(function ($query) use ($customer) {
                $query->where('customer_id', $customer->id)
                    ->orWhere('id', $customer->contract_id);
            })
            ->exists();

        if ($hasActiveContract) {
            abort(422, 'Khách thuê đang thuộc hợp đồng còn hiệu lực nên không thể xóa.');
        }

        $deletedCustomer = DB::transaction(function () use ($customer) {
            $room = $customer->room;
            $customer->update([
                'status' => Customer::STATUS_DELETED,
            ]);
            $this->syncRoomStatus($room->fresh());

            return $customer->fresh(['room']);
        });

        event(new SmartLockAccessRevocationRequested(
            null,
            [$deletedCustomer->id],
            optional($deletedCustomer->room)->householder_id
        ));

        return true;
    }

    protected function findRoom(int $roomId, int $householderId)
    {
        return Room::where('id', $roomId)
            ->where('householder_id', $householderId)
            ->where('status', '!=', Room::STATUS_DELETED)
            ->firstOrFail();
    }

    protected function ensureRoomHasCapacity(Room $room, ?int $ignoreCustomerId)
    {
        if (!$room->limit) {
            return;
        }

        $activeCustomers = Customer::where('room_id', $room->id)
            ->where('status', '!=', Customer::STATUS_DELETED)
            ->when($ignoreCustomerId, function ($query) use ($ignoreCustomerId) {
                $query->where('id', '!=', $ignoreCustomerId);
            })
            ->count();

        if ($activeCustomers >= $room->limit) {
            abort(422, 'Phòng đã đạt tới số lượng khách tối đa.');
        }
    }

    protected function syncRoomStatus(?Room $room)
    {
        if (!$room || $room->status === Room::STATUS_DELETED) {
            return;
        }

        $hasCustomers = Customer::where('room_id', $room->id)
            ->where('status', '!=', Customer::STATUS_DELETED)
            ->exists();

        if ($hasCustomers) {
            $room->update(['status' => Room::STATUS_OCCUPIED]);

            return;
        }

        if ($room->status === Room::STATUS_OCCUPIED) {
            $room->update(['status' => Room::STATUS_AVAILABLE]);
        }
    }

    protected function isUniqueValueInRoom(string $column, string $value, int $roomId, ?int $ignoreCustomerId = null): bool
    {
        return !Customer::where('room_id', $roomId)
            ->where($column, $value)
            ->where('status', '!=', Customer::STATUS_DELETED)
            ->when($ignoreCustomerId, function ($query) use ($ignoreCustomerId) {
                $query->where('id', '!=', $ignoreCustomerId);
            })
            ->exists();
    }
}
