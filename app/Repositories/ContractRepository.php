<?php

namespace App\Repositories;

use App\Events\CustomerEkeyRequested;
use App\Events\CustomerCardRequested;
use App\Events\CustomerPasscodeRequested;
use App\Events\SmartLockAccessRevocationRequested;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Room;
use App\Models\SmartLock;
use App\Repositories\Interfaces\ContractRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ContractRepository implements ContractRepositoryInterface
{
    public function getAll(int $householderId)
    {
        return Contract::with([
            'room.block',
            'primaryCustomer',
            'customers.room',
        ])
            ->where('householder_id', $householderId)
            ->latest()
            ->get();
    }

    public function findById(int $id, int $householderId)
    {
        return Contract::with([
            'room.block',
            'primaryCustomer',
            'customers.room',
        ])
            ->where('householder_id', $householderId)
            ->find($id);
    }

    public function create(array $data, int $householderId)
    {
        $grantSmartLockAccess = $data['grant_smart_lock_access'] ?? true;

        $contract = DB::transaction(function () use ($data, $householderId) {
            $room = Room::where('id', (int) $data['room_id'])
                ->where('householder_id', $householderId)
                ->where('status', '!=', Room::STATUS_DELETED)
                ->firstOrFail();

            $hasActiveContract = Contract::where('room_id', $room->id)
                ->where('status', Contract::STATUS_ACTIVE)
                ->exists();

            if ($hasActiveContract) {
                abort(422, 'Phòng này đã có hợp đồng còn hiệu lực.');
            }

            $currentCustomers = Customer::where('room_id', $room->id)
                ->where('status', '!=', Customer::STATUS_DELETED)
                ->count();

            if ($room->limit && ($currentCustomers + 1) > $room->limit) {
                abort(422, 'Phòng đã đạt tới số lượng khách tối đa.');
            }

            // Tạo khách thuê chính ngay trong flow tạo hợp đồng.
            $primaryCustomer = Customer::create([
                'room_id' => $room->id,
                'name' => $data['customer']['name'],
                'phone' => $data['customer']['phone'] ?? null,
                'email' => $data['customer']['email'] ?? null,
                'id_card' => $data['customer']['id_card'] ?? null,
                'address' => $data['customer']['address'] ?? null,
                'notes' => $data['customer']['notes'] ?? null,
                'status' => $data['customer']['status'] ?? Customer::STATUS_ACTIVE,
            ]);

            $contract = Contract::create([
                'room_id' => $room->id,
                'householder_id' => $householderId,
                'customer_id' => $primaryCustomer->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'deposit' => $data['deposit'] ?? null,
                'price' => $data['price'] ?? $room->price,
                'monthly_rent' => $data['monthly_rent'],
                'status' => $data['status'] ?? Contract::STATUS_ACTIVE,
            ]);

            $primaryCustomer->update([
                'contract_id' => $contract->id,
            ]);

            if ($room->status !== Room::STATUS_OCCUPIED) {
                $room->update([
                    'status' => Room::STATUS_OCCUPIED,
                ]);
            }

            return $contract->fresh([
                'room.block',
                'primaryCustomer',
                'customers.room',
            ]);
        });

        //nếu chủ nhà chọn options grant_smart_lock_access là true thì mới thực hiện send eKey
        if ($grantSmartLockAccess && $contract->primaryCustomer) {
            // add eKey access
            $grantAccessEkey = array_key_exists('grant_access_ekey', $data)
                ? (bool) $data['grant_access_ekey']
                : true;

            if ($grantAccessEkey) {
                event(new CustomerEkeyRequested(
                    $contract->primaryCustomer,
                    'ttlock',
                    $contract
                ));
            }

            // add card access
            if (!empty($data['grant_access_card'])) {
                event(new CustomerCardRequested(
                    $contract->primaryCustomer,
                    'ttlock',
                    $contract,
                    (string) $data['credential_number']
                ));
            }

            // add passcode access
            $grantAccessPasscode = array_key_exists('grant_access_passcode', $data)
                ? (bool) $data['grant_access_passcode']
                : true;

            if ($grantAccessPasscode) {
                event(new CustomerPasscodeRequested(
                    $contract->primaryCustomer,
                    'ttlock',
                    $contract
                ));

                $contract->smart_lock_passcode = $this->resolvePasscodeInfo($contract);
            }
        }
        return $contract;
    }

    public function end(int $id, int $householderId)
    {
        $endedCustomerIds = [];

        $contract = DB::transaction(function () use ($id, $householderId, &$endedCustomerIds) {
            $contract = Contract::with([
                'room',
                'customers',
                'householder',
            ])
                ->where('householder_id', $householderId)
                ->where('status', Contract::STATUS_ACTIVE)
                ->find($id);

            if (!$contract) {
                return null;
            }

            $customerIds = $contract->customers->pluck('id')->all();
            $endedCustomerIds = $customerIds;

            if (!empty($customerIds)) {
                Customer::whereIn('id', $customerIds)->update([
                    'contract_id' => null,
                    'status' => Customer::STATUS_DELETED,
                ]);
            }

            $contract->update([
                'status' => Contract::STATUS_INACTIVE,
            ]);

            $hasActiveContract = Contract::where('room_id', $contract->room_id)
                ->where('status', Contract::STATUS_ACTIVE)
                ->exists();

            if ($contract->room && !$hasActiveContract) {
                $contract->room->update([
                    'status' => Room::STATUS_AVAILABLE,
                ]);
            }

            return $contract->fresh([
                'householder',
                'room.block',
                'primaryCustomer',
                'customers.room',
            ]);
        });

        if ($contract && !empty($endedCustomerIds)) {
            event(new SmartLockAccessRevocationRequested($contract, $endedCustomerIds));
        }

        return $contract;
    }

    protected function resolvePasscodeInfo(Contract $contract): ?array
    {
        $passcode = SmartLock::where('customer_id', $contract->customer_id)
            ->where('unlock_type', SmartLock::UNLOCK_TYPE_PASSCODE)
            ->where('status', SmartLock::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        if (!$passcode) {
            return null;
        }

        return [
            'success' => true,
            'message' => 'Tạo passcode cho khách thuê thành công.',
            'passcode' => $passcode->credential_number,
            'keyboard_pwd_id' => $passcode->key_id,
        ];
    }
}
