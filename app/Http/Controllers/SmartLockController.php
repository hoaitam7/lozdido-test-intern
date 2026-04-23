<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterSmartLockAccountRequest;
use App\Http\Resources\DeviceResource;
use App\Models\Householder;
use App\Models\IotConnection;
use App\Repositories\Interfaces\DeviceRepositoryInterface;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SmartLockController extends Controller
{
    /** @var HouseholderRepositoryInterface */
    protected $householderRepository;

    /** @var DeviceRepositoryInterface */
    protected $deviceRepository;

    public function __construct(
        HouseholderRepositoryInterface $householderRepository,
        DeviceRepositoryInterface $deviceRepository
    ) {
        $this->householderRepository = $householderRepository;
        $this->deviceRepository = $deviceRepository;
    }

    /**
     * Đăng ký tài khoản smart lock mới cho householder trên provider được chọn.
     *
     * @param RegisterSmartLockAccountRequest $request
     * @param string $provider
     * @return \Illuminate\Http\JsonResponse
     */
    public function registerHouseholder(RegisterSmartLockAccountRequest $request, string $provider)
    {
        $householder = $request->user();

        try {
            $result = SmartLockFactory::make($provider)->registerHouseholder([
                'username' => $request->username,
                'password' => $request->password,
                'householder' => $householder,
            ]);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            return $this->sendError(
                $result['response']['errmsg'] ?? 'Đăng ký tài khoản smart lock thất bại.',
                $result['response'] ?? [],
                $result['status_code'] ?? 400
            );
        }

        $updatedHouseholder = $this->persistSmartLockAccount(
            $householder,
            $provider,
            $result['response']['username'] ?? $request->username,
            $request->password
        );

        return $this->sendResponse([
            'provider' => $provider,
            'smartlock_account' => $updatedHouseholder->getSmartLockAccount(),
            'provider_response' => $result['response'] ?? [],
        ], 'Đăng ký tài khoản smart lock thành công.', 201);
    }

    /**
     * Cập nhật thông tin tài khoản smart lock có sẵn của householder vào DB.
     *
     * @param RegisterSmartLockAccountRequest $request
     * @param string $provider
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateHouseholderAccount(RegisterSmartLockAccountRequest $request, string $provider)
    {
        $householder = $request->user();

        try {
            SmartLockFactory::make($provider);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        $updatedHouseholder = $this->persistSmartLockAccount(
            $householder,
            $provider,
            $request->username,
            $request->password
        );

        return $this->sendResponse([
            'provider' => $provider,
            'smartlock_account' => $updatedHouseholder->getSmartLockAccount(),
        ], 'Cập nhật tài khoản smart lock thành công.');
    }

    /**
     * Lấy access token cloud từ provider và lưu vào bảng iot_connections.
     *
     * @param Request $request
     * @param string $provider
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConnectionToken(Request $request, string $provider)
    {
        $householder = $request->user();

        try {
            $result = SmartLockFactory::make($provider)->getAccessToken($householder);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            return $this->sendError(
                $result['response']['errmsg'] ?? 'Lấy access token smart lock thất bại.',
                $result['response'] ?? [],
                $result['status_code'] ?? 400
            );
        }

        $response = $result['response'];

        $connection = IotConnection::updateOrCreate(
            [
                'householder_id' => $householder->id,
                'provider' => $provider,
            ],
            [
                'access_token' => $response['access_token'],
                'refresh_token' => $response['refresh_token'] ?? null,
                'expires_at' => !empty($response['expires_in']) ? now()->addSeconds((int) $response['expires_in']) : null,
                'provider_data' => null,
            ]
        );

        return $this->sendResponse([
            'provider' => $provider,
            'connection' => $connection,
            'provider_response' => $response,
        ], 'Lấy và lưu access token smart lock thành công.');
    }

    public function unlock(Request $request, string $provider, $deviceId)
    {
        return $this->operateLock($request, $provider, (int) $deviceId, 'unlock');
    }

    public function lock(Request $request, string $provider, $deviceId)
    {
        return $this->operateLock($request, $provider, (int) $deviceId, 'lock');
    }

    public function freezeKey(Request $request, string $provider, $keyId)
    {
        return $this->operateKey($request, $provider, (int) $keyId, 'freeze');
    }

    public function unfreezeKey(Request $request, string $provider, $keyId)
    {
        return $this->operateKey($request, $provider, (int) $keyId, 'unfreeze');
    }

    /**
     * Điều khiển khóa thông qua provider smart lock dựa trên device đã đồng bộ.
     *
     * @param Request $request
     * @param string $provider
     * @param int $deviceId
     * @param string $action
     * @return \Illuminate\Http\JsonResponse
     */
    protected function operateLock(Request $request, string $provider, int $deviceId, string $action)
    {
        $householderId = $request->user()->id;

        $device = $this->deviceRepository->findActiveDevice($deviceId, $householderId, $provider);

        if (!$device) {
            return $this->sendError('Không tìm thấy thiết bị đang hoạt động để điều khiển.', [], 404);
        }

        $connection = $this->deviceRepository->findConnection($householderId, $provider);

        if (!$connection) {
            return $this->sendError('Chưa có access token smart lock. Vui lòng lấy token trước khi điều khiển thiết bị.', [], 422);
        }

        try {
            $service = SmartLockFactory::make($provider);
            $result = $action === 'unlock'
                ? $service->unlockDevice($connection, $device)
                : $service->lockDevice($connection, $device);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            $statusCode = (int) ($result['status_code'] ?? 400);

            return $this->sendError(
                $result['response']['errmsg'] ?? 'Điều khiển thiết bị smart lock thất bại.',
                $result['response'] ?? [],
                $statusCode >= 400 ? $statusCode : 400
            );
        }

        return $this->sendResponse([
            'provider' => $provider,
            'action' => $action,
            'device' => new DeviceResource($device),
            'provider_response' => $result['response'] ?? [],
        ], $action === 'unlock' ? 'Mở khóa thiết bị thành công.' : 'Khóa thiết bị thành công.');
    }

    protected function operateKey(Request $request, string $provider, int $keyId, string $action)
    {
        if ($keyId <= 0) {
            return $this->sendError('TTLock keyId không hợp lệ.', [], 422);
        }

        $householderId = $request->user()->id;
        $connection = $this->deviceRepository->findConnection($householderId, $provider);

        if (!$connection) {
            return $this->sendError('Chưa có access token smart lock. Vui lòng lấy token trước khi thao tác quyền ekey.', [], 422);
        }

        try {
            $service = SmartLockFactory::make($provider);
            $result = $action === 'freeze'
                ? $service->freezeKey($connection, $keyId)
                : $service->unfreezeKey($connection, $keyId);
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($result['success'])) {
            $statusCode = (int) ($result['status_code'] ?? 400);

            return $this->sendError(
                $result['response']['errmsg'] ?? 'Thao tác quyền ekey smart lock thất bại.',
                $result['response'] ?? [],
                $statusCode >= 400 ? $statusCode : 400
            );
        }

        return $this->sendResponse([
            'provider' => $provider,
            'action' => $action,
            'key_id' => $keyId,
            'provider_response' => $result['response'] ?? [],
        ], $action === 'freeze' ? 'Khóa quyền ekey thành công.' : 'Mở khóa quyền ekey thành công.');
    }

    protected function persistSmartLockAccount(
        Householder $householder,
        string $provider,
        string $username,
        string $password
    ): Householder {
        return $this->householderRepository->updateSmartLockAccount(
            $householder->id,
            [
                'provider' => $provider,
                'username' => $username,
                'password' => $password,
            ]
        );
    }
}
