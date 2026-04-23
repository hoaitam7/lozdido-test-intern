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

            $currentCustomers = Customer::where('room_id', $room->id)
                ->where('status', '!=', Customer::STATUS_DELETED)
                ->count();

            if ($room->limit && ($currentCustomers + 1) > $room->limit) {
                abort(422, 'Phong da dat toi so luong khach toi da.');
            }

            // Tạo khách thuê chính ngay trong flow tạo hợp đồng.
            $customer = Customer::create([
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
                'customer_id' => $customer->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'deposit' => $data['deposit'] ?? null,
                'price' => $data['price'] ?? $room->price,
                'monthly_rent' => $data['monthly_rent'],
                'status' => $data['status'] ?? Contract::STATUS_ACTIVE,
            ]);

            $customer->update([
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

        //TODO: Send eKey cho khách thuê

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

        // TODO: Sau này thu hồi quyền truy cập smart lock của khách thuê trong hợp đồng tại đây.

        return $contract;
    }
}
