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
     * Lấy danh sách hợp đồng của chủ nhà đang đăng nhập.
     *
     * @param  int  $householderId ID chủ nhà đang thao tác.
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
     * Lấy chi tiết hợp đồng theo ID trong phạm vi chủ nhà đang đăng nhập.
     *
     * @param  int  $id ID hợp đồng cần xem.
     * @param  int  $householderId ID chủ nhà đang thao tác.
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
     * Tạo hợp đồng cho 1 phòng, gán các khách thuê vào hợp đồng và cập nhật trạng thái phòng.
     *
     * @param  array<string, mixed>  $data Dữ liệu hợp đồng từ request.
     * @param  int  $householderId ID chủ nhà đang thao tác.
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
                abort(422, 'Phòng này đã có hợp đồng còn hiệu lực.');
            }

            // Gom người đại diện vào danh sách customer của hợp đồng.
            $customerIds = $data['customer_ids'] ?? [];
            $customerIds[] = (int) $data['customer_id'];
            $customerIds = array_values(array_unique(array_map('intval', $customerIds)));

            $customers = Customer::whereIn('id', $customerIds)
                ->where('room_id', $room->id)
                ->where('status', '!=', Customer::STATUS_DELETED)
                ->get();

            if ($customers->count() !== count($customerIds)) {
                abort(422, 'Danh sách khách thuê không hợp lệ cho phòng này.');
            }

            if ($room->limit && $customers->count() > $room->limit) {
                abort(422, 'Số lượng khách trong hợp đồng vượt quá giới hạn của phòng.');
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

            // Gán tất cả customer vào hợp đồng vừa tạo.
            Customer::whereIn('id', $customers->pluck('id')->all())->update([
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

        $this->eventCreateTTLock($contract);

        return $contract;
    }

    /**
     * Kết thúc hợp đồng, xóa khách thuê khỏi hợp đồng và chuyển phòng về trạng thái trống.
     *
     * @param  int  $id ID hợp đồng cần kết thúc.
     * @param  int  $householderId ID chủ nhà đang thao tác.
     * @return \App\Models\Contract|null
     */
    public function end(int $id, int $householderId)
    {
        $contract = DB::transaction(function () use ($id, $householderId) {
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

        return $contract;
    }

    /**
     * Nơi gọi sang SmartLockService.
     *
     * @param  \App\Models\Contract  $contract Hợp đồng vừa tạo xong.
     * @return void
     */
    ////event create account ttlock + access grant separate service TTLockService
    protected function eventCreateTTLock(Contract $contract): void
    {
        // TODO: Sau này code TTLock tại đây.
        // 1. Lấy người dùng tên hợp đồng: $contract->primaryCustomer
        // 2. Gọi service TTLock để tạo tài khoản cho khách thuê
        // 3. Tìm thiết bị smart lock của room hoặc block
        // 4. Phân quyền truy cập sau khi tạo tài khoản thành công
        // *để ngoài transaction vì đoạn này sẽ gọi API bên ngoài.

        // create contract
        // -> tìm device/lock của room
        // -> lấy lockId
        // -> lấy TTLock username của customer
        // -> gọi /v3/key/send
        // -> lưu keyId, lockId, customer_id, contract_id, status=active


    }

    /**
     * Thu hồi smart lock access khi kết thúc hợp đồng.
     *
     * @param  \App\Models\Contract  $contract Hợp đồng vừa kết thúc.
     * @param  \Illuminate\Support\Collection<int, \App\Models\Customer>  $customers Danh sách khách thuê bị xóa khỏi hợp đồng.
     * @return void
     */
    protected function eventEndTTLock(Contract $contract, $customers): void
    {
        // TODO: Sau này khi hệ thống kết nối smart lock, thu hồi access tại đây.
    }

    //end contract
    // -> lấy smart_lock_accesses theo contract_id
    // -> với mỗi access có keyId
    // -> gọi /v3/key/delete
    // -> update status=revoked, revoked_at=now
}
