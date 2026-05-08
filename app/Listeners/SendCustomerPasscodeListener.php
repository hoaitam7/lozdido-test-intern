<?php

namespace App\Listeners;

use App\Events\CustomerPasscodeRequested;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Device;
use App\Models\IotConnection;
use App\Models\SmartLock;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SendCustomerPasscodeListener
{
    public function handle(CustomerPasscodeRequested $event): array
    {
        $customer = Customer::with(['room.block', 'contract', 'contract.householder'])->find($event->customer->id);

        if (!$customer) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy khách thuê để tạo passcode.',
            ];
        }

        $contract = $event->contract;

        if (!$contract) {
            return [
                'success' => false,
                'message' => 'Khách thuê chưa thuộc hợp đồng nào nên chưa thể tạo passcode.',
            ];
        }

        $device = $this->resolveDevice($customer, $event->provider);

        if (!$device) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy thiết bị smart lock phù hợp để tạo passcode.',
            ];
        }

        $connection = $this->resolveConnection($contract, $event->provider);

        if (!$connection) {
            return [
                'success' => false,
                'message' => 'Chưa có access token smart lock để tạo passcode.',
            ];
        }

        try {
            $result = SmartLockFactory::make($event->provider)->grantPasscodeAccess([
                'customer' => $customer,
                'connection' => $connection,
                'contract' => $contract,
            ], $device);

            Log::info('Tạo passcode cho khách thuê', [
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
            Log::error('Tạo passcode cho khách thuê thất bại.', [
                'customer_id' => $customer->id,
                'contract_id' => $contract->id,
                'provider' => $event->provider,
                'error' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Tạo passcode cho khách thuê thất bại.',
            ];
        }

        if (empty($result['success'])) {
            return [
                'success' => false,
                'message' => $result['response']['errmsg'] ?? $result['message'] ?? 'Tạo passcode cho khách thuê thất bại.',
                'provider_response' => $result['response'] ?? [],
            ];
        }

        $response = $result['response'] ?? [];
        $smartLock = SmartLock::updateOrCreate(
            [
                'device_id' => $device->id,
                'customer_id' => $customer->id,
                'unlock_type' => SmartLock::UNLOCK_TYPE_PASSCODE,
            ],
            [
                'key_id' => isset($response['keyboardPwdId']) ? (string) $response['keyboardPwdId'] : null,
                'credential_number' => isset($response['keyboardPwd']) ? (string) $response['keyboardPwd'] : null,
                'granted_at' => now(),
                'revoked_at' => null,
                'status' => SmartLock::STATUS_ACTIVE,
            ]
        );

        return [
            'success' => true,
            'message' => 'Tạo passcode cho khách thuê thành công.',
            'passcode' => $smartLock->credential_number,
            'keyboard_pwd_id' => $smartLock->key_id,
            'smart_lock' => $smartLock->fresh(['device', 'customer']),
            'provider_response' => $response,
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
