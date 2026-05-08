<?php

namespace App\Listeners;

use App\Events\SmartLockAccessRevocationRequested;
use App\Models\IotConnection;
use App\Models\SmartLock;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Service\SmartLockFactory;

class DeleteSmartLockAccessListener
{
    public function handle(SmartLockAccessRevocationRequested $event): array
    {
        $customerIds = array_values(array_filter(array_unique($event->customerIds)));
        $householderId = $event->householderId;

        if (empty($customerIds)) {
            return [
                'success' => true,
                'message' => 'Không có khách thuê nào cần thu hồi quyền smart lock.',
                'deleted_count' => 0,
            ];
        }

        $smartLocks = SmartLock::with(['device', 'customer'])
            ->whereIn('customer_id', $customerIds)
            ->whereIn('unlock_type', [
                SmartLock::UNLOCK_TYPE_EKEY,
                SmartLock::UNLOCK_TYPE_CARD,
                SmartLock::UNLOCK_TYPE_PASSCODE,
            ])
            ->get();

        if ($smartLocks->isEmpty()) {
            return [
                'success' => true,
                'message' => 'Không tìm thấy quyền smart lock nào cần xóa.',
                'deleted_count' => 0,
            ];
        }

        $deletedCount = 0;
        $errors = [];
        $connections = [];

        foreach ($smartLocks as $smartLock) {
            $provider = $smartLock->device->provider ?? config('smartlock.default', 'ttlock');

            try {
                $connection = $connections[$provider] ?? null;

                if (!$connection) {
                    $connection = $this->resolveConnection($householderId, $provider);
                    $connections[$provider] = $connection;
                }

                if (!$connection) {
                    $errors[] = [
                        'smart_lock_id' => $smartLock->id,
                        'message' => 'Chưa có access token smart lock để thu hồi quyền.',
                    ];

                    continue;
                }

                if (empty($smartLock->key_id)) {
                    Log::warning('Smart lock row không có key_id, sẽ xóa local record.', [
                        'smart_lock_id' => $smartLock->id,
                        'customer_id' => $smartLock->customer_id,
                        'unlock_type' => $smartLock->unlock_type,
                    ]);

                    $smartLock->delete();
                    $deletedCount++;

                    continue;
                }

                $result = SmartLockFactory::make($provider)->revokeAccess([
                    'connection' => $connection,
                    'smart_lock' => $smartLock,
                    'contract' => $event->contract,
                    'customer' => $smartLock->customer,
                ], $smartLock->device);

                Log::info('Thu hồi quyền smart lock', [
                    'contract_id' => optional($event->contract)->id,
                    'smart_lock_id' => $smartLock->id,
                    'provider' => $provider,
                    'unlock_type' => $smartLock->unlock_type,
                    'result' => $result,
                ]);

                if (empty($result['success'])) {
                    $errors[] = [
                        'smart_lock_id' => $smartLock->id,
                        'message' => $result['response']['errmsg'] ?? $result['message'] ?? 'Thu hồi quyền smart lock thất bại.',
                        'provider_response' => $result['response'] ?? [],
                    ];

                    continue;
                }

                $smartLock->delete();
                $deletedCount++;
            } catch (InvalidArgumentException $exception) {
                $errors[] = [
                    'smart_lock_id' => $smartLock->id,
                    'message' => $exception->getMessage(),
                ];
            } catch (\Throwable $exception) {
                Log::error('Thu hồi quyền smart lock thất bại.', [
                    'contract_id' => optional($event->contract)->id,
                    'smart_lock_id' => $smartLock->id,
                    'unlock_type' => $smartLock->unlock_type,
                    'error' => $exception->getMessage(),
                ]);

                $errors[] = [
                    'smart_lock_id' => $smartLock->id,
                    'message' => 'Thu hồi quyền smart lock thất bại.',
                ];
            }
        }

        return [
            'success' => empty($errors),
            'message' => empty($errors)
                ? 'Thu hồi toàn bộ quyền smart lock thành công.'
                : 'Đã thu hồi một phần quyền smart lock.',
            'deleted_count' => $deletedCount,
            'errors' => $errors,
        ];
    }

    protected function resolveConnection(?int $householderId, string $provider): ?IotConnection
    {
        if (!$householderId) {
            return null;
        }

        return IotConnection::where('householder_id', $householderId)
            ->where('provider', $provider)
            ->first();
    }
}
