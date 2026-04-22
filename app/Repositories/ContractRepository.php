<?php

namespace App\Repositories;

use App\Models\Contract;
use App\Models\Customer;
use App\Models\Room;
use App\Repositories\Interfaces\ContractRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ContractRepository implements ContractRepositoryInterface
{
    /**
     * Lay danh sach hop dong cua chu nha dang dang nhap.
     *
     * @param  int  $householderId ID chu nha dang thao tac.
     * @return \Illuminate\Database\Eloquent\Collection<int, \App\Models\Contract>
     */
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

    /**
     * Lay chi tiet hop dong theo ID trong pham vi chu nha dang dang nhap.
     *
     * @param  int  $id ID hop dong can xem.
     * @param  int  $householderId ID chu nha dang thao tac.
     * @return \App\Models\Contract|null
     */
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

    /**
     * Tao hop dong cho 1 phong, gan cac khach thue vao hop dong va cap nhat trang thai phong.
     *
     * @param  array<string, mixed>  $data Du lieu hop dong tu request.
     * @param  int  $householderId ID chu nha dang thao tac.
     * @return \App\Models\Contract
     */
    public function create(array $data, int $householderId)
    {
        $contract = DB::transaction(function () use ($data, $householderId) {
            $room = Room::where('id', (int) $data['room_id'])
                ->where('householder_id', $householderId)
                ->where('status', '!=', Room::STATUS_DELETED)
                ->firstOrFail();

            $hasActiveContract = Contract::where('room_id', $room->id)
                ->where('status', Contract::STATUS_ACTIVE)
                ->exists();

            if ($hasActiveContract) {
                abort(422, 'Phong nay da co hop dong con hieu luc.');
            }

            // Gom nguoi dai dien vao danh sach customer cua hop dong.
            $customerIds = $data['customer_ids'] ?? [];
            $customerIds[] = (int) $data['customer_id'];
            $customerIds = array_values(array_unique(array_map('intval', $customerIds)));

            $customers = Customer::whereIn('id', $customerIds)
                ->where('room_id', $room->id)
                ->where('status', '!=', Customer::STATUS_DELETED)
                ->get();

            if ($customers->count() !== count($customerIds)) {
                abort(422, 'Danh sach khach thue khong hop le cho phong nay.');
            }

            if ($room->limit && $customers->count() > $room->limit) {
                abort(422, 'So luong khach trong hop dong vuot qua gioi han cua phong.');
            }

            $contract = Contract::create([
                'room_id' => $room->id,
                'householder_id' => $householderId,
                'customer_id' => (int) $data['customer_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'deposit' => $data['deposit'] ?? null,
                'price' => $data['price'] ?? $room->price,
                'monthly_rent' => $data['monthly_rent'],
                'status' => $data['status'] ?? Contract::STATUS_ACTIVE,
            ]);

            // Gan tat ca customer vao hop dong vua tao.
            Customer::whereIn('id', $customers->pluck('id')->all())->update([
                'contract_id' => $contract->id,
            ]);

            if ($room->status !== Room::STATUS_OCCUPIED) {
                $room->update([
                    'status' => Room::STATUS_OCCUPIED,
                ]);
            }

            return $contract->fresh([
                'room.block', //load qh room -> block
                'primaryCustomer', //load qh customer dai dien cua hop dong
                'customers.room', //load qh customers -> room
            ]);
        });

        $this->eventCreateTTLock($contract);

        return $contract;
    }

    /**
     * Noi goi sang SmartLockService.
     *
     * @param  \App\Models\Contract  $contract Hop dong vua tao xong.
     * @return void
     */
    ////event create account ttlock + access grant separate service TTLockService
    protected function eventCreateTTLock(Contract $contract): void
    {
        // TODO: Sau nay code TTLock tai day.
        // 1. Lay nguoi dung ten hop dong: $contract->primaryCustomer
        // 2. Goi service TTLock de tao tai khoan cho khach thue
        // 3. Tim thiet bi smart lock cua room hoac block
        // 4. Phan quyen truy cap sau khi tao tai khoan thanh cong
        // *de ngoai transaction vi doan nay se goi API ben ngoai.

        // create contract
        // -> tìm device/lock của room
        // -> lấy lockId
        // -> lấy TTLock username của customer
        // -> gọi /v3/key/send
        // -> lưu keyId, lockId, customer_id, contract_id, status=active


    }

    //end contract
    // -> lấy smart_lock_accesses theo contract_id
    // -> với mỗi access có keyId
    // -> gọi /v3/key/delete
    // -> update status=revoked, revoked_at=now
}
