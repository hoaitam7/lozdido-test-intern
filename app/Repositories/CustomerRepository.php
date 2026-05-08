<?php

namespace App\Repositories;

use App\Events\CustomerCardRequested;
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
            $grantAccessEkey = array_key_exists('grant_access_ekey', $data)
                ? (bool) $data['grant_access_ekey']
                : true;

            if ($grantAccessEkey) {
                event(new CustomerEkeyRequested($customer, 'ttlock', $customer->contract));
            }

            if (!empty($data['grant_access_card'])) {
                event(new CustomerCardRequested(
                    $customer,
                    'ttlock',
                    $customer->contract,
                    (string) ($data['credential_number'] ?? '')
                ));
            }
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

    public function delete(int $id, int $householderId, ?int $newPrimaryCustomerId = null)
    {
        $customer = $this->findById($id, $householderId);

        if (!$customer) {
            return false;
        }

        $deletedCustomer = DB::transaction(function () use ($customer, $newPrimaryCustomerId) {
            // Tìm hợp đồng active của khách thuê
            $activeContract = $this->resolveActiveContractForCustomer($customer);

            // Chỉ xử lý chuyển đại diện khi khách đang xóa là đại diện của hợp đồng active.
            if ($activeContract) {
                $this->handleActiveContractCustomerDeletion($customer, $activeContract, $newPrimaryCustomerId);
            }

            $room = $customer->room()->first();

            $customer->update([
                'contract_id' => null,
                'status' => Customer::STATUS_DELETED,
            ]);

            $this->syncRoomStatus($room ? $room->fresh() : null);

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

    // Tìm hợp đồng active của khách thuê để phân nhánh flow xóa phù hợp.
    protected function resolveActiveContractForCustomer(Customer $customer): ?Contract
    {
        if (!$customer->contract_id) {
            return null;
        }

        return Contract::where('id', $customer->contract_id)
            ->where('status', Contract::STATUS_ACTIVE)
            ->first();
    }

    // Xử lý logic chuyển đại diện trước khi xóa nếu khách thuê đang là đại diện hợp đồng.
    protected function handleActiveContractCustomerDeletion(
        Customer $customer,
        Contract $contract,
        ?int $newPrimaryCustomerId
    ): void {
        $isPrimaryCustomer = (int) $contract->customer_id === (int) $customer->id;

        if (!$isPrimaryCustomer) {
            return;
        }

        $replacementCustomers = Customer::where('room_id', $customer->room_id)
            ->where('contract_id', $contract->id)
            ->where('status', Customer::STATUS_ACTIVE)
            ->where('id', '!=', $customer->id)
            ->get();

        if ($replacementCustomers->isEmpty()) {
            abort(422, 'Không thể xóa người đại diện cuối cùng của hợp đồng. Vui lòng kết thúc hợp đồng trước.');
        }

        if (!$newPrimaryCustomerId) {
            abort(422, 'Khách thuê này đang là đại diện hợp đồng. Vui lòng chuyển đại diện trước khi xóa.');
        }

        if ($newPrimaryCustomerId === (int) $customer->id) {
            abort(422, 'Không thể chọn chính khách thuê đang bị xóa làm đại diện mới.');
        }

        $replacementCustomer = $replacementCustomers->firstWhere('id', $newPrimaryCustomerId);

        if (!$replacementCustomer) {
            abort(422, 'Người được chọn làm đại diện mới phải là khách thuê còn hoạt động trong cùng phòng và cùng hợp đồng.');
        }

        $contract->update([
            'customer_id' => $replacementCustomer->id,
        ]);
    }
}
