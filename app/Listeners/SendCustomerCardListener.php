<?php

namespace App\Listeners;

use App\Events\CustomerCardRequested;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Device;
use App\Models\IotConnection;
use App\Models\SmartLock;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SendCustomerCardListener
{
    public function handle(CustomerCardRequested $event): array
    {
        $customer = Customer::with(['room.block', 'contract', 'contract.householder'])->find($event->customer->id);

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy khách thuê để tạo thẻ từ.',
            ];
        }

        $contract = $event->contract;

        if (!$contract) {
            return [
                'success' => false,
                'message' => 'Khách thuê chưa thuộc hợp đồng nào nên chưa thể tạo thẻ từ.',
            ];
        }

        $device = $this->resolveDevice($customer, $event->provider);

        if (!$device) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy thiết bị smart lock phù hợp để tạo thẻ từ.',
            ];
        }

        $connection = $this->resolveConnection($contract, $event->provider);

        if (!$connection) {
            return [
                'success' => false,
                'message' => 'Chưa có access token smart lock để tạo thẻ từ.',
            ];
        }

        try {
            $result = SmartLockFactory::make($event->provider)->grantCardAccess([
                'customer' => $customer,
                'connection' => $connection,
                'contract' => $contract,
                'credential_number' => $event->credentialNumber,
            ], $device);

            Log::info('Tạo thẻ từ cho khách thuê', [
                'customer_id' => $customer->id,
                'contract_id' => $contract->id,
                'device_id' => $device->id,
                'provider' => $event->provider,
                'result' => $result,
            ]);
        } catch (InvalidArgumentException $exception) {
            return [
                'success' => false,
                'message' => $exception->getMessage(),
            ];
        } catch (\Throwable $exception) {
            Log::error('Tạo thẻ từ cho khách thuê thất bại.', [
                'customer_id' => $customer->id,
                'contract_id' => $contract->id,
                'provider' => $event->provider,
                'error' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Tạo thẻ từ cho khách thuê thất bại.',
            ];
        }

        if (empty($result['success'])) {
            return [
                'success' => false,
                'message' => $result['response']['errmsg'] ?? $result['message'] ?? 'Tạo thẻ từ cho khách thuê thất bại.',
                'provider_response' => $result['response'] ?? [],
            ];
        }

        $smartLock = SmartLock::updateOrCreate(
            [
                'device_id' => $device->id,
                'customer_id' => $customer->id,
                'unlock_type' => SmartLock::UNLOCK_TYPE_CARD,
            ],
            [
                'key_id' => isset($result['response']['cardId']) ? (string) $result['response']['cardId'] : null,
                'credential_number' => $event->credentialNumber,
                'granted_at' => now(),
                'revoked_at' => null,
                'status' => SmartLock::STATUS_ACTIVE,
            ]
        );

        return [
            'success' => true,
            'message' => 'Tạo thẻ từ cho khách thuê thành công.',
            'smart_lock' => $smartLock->fresh(['device', 'customer']),
            'provider_response' => $result['response'] ?? [],
        ];
    }

    protected function resolveDevice(Customer $customer, string $provider): ?Device
    {
        $roomDevice = Device::where('room_id', $customer->room_id)
            ->where('householder_id', $customer->room->householder_id)
            ->where('provider', $provider)
            ->where('status', Device::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        if ($roomDevice) {
            return $roomDevice;
        }

        return Device::where('block_id', $customer->room->block_id)
            ->where('householder_id', $customer->room->householder_id)
            ->where('provider', $provider)
            ->where('status', Device::STATUS_ACTIVE)
            ->latest('id')
            ->first();
    }

    protected function resolveConnection(Contract $contract, string $provider): ?IotConnection
    {
        return IotConnection::where('householder_id', $contract->householder_id)
            ->where('provider', $provider)
            ->first();
    }
}
