<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterSmartLockAccountRequest;
use App\Http\Resources\DeviceResource;
use App\Http\Resources\SmartLockConnectionResource;
use App\Http\Resources\SmartLockRegistrationResource;
use App\Models\IotConnection;
use App\Repositories\Interfaces\DeviceRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SmartLockController extends Controller
{
    protected $deviceRepository;

    public function __construct(DeviceRepositoryInterface $deviceRepository)
    {
        $this->deviceRepository = $deviceRepository;
    }

    public function registerHouseholder(RegisterSmartLockAccountRequest $request, string $provider)
    {
        $householder = $request->user();

        try {
            $service = SmartLockFactory::make($provider);
            $registerResult = $service->registerHouseholder($request->credentials());
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($registerResult['success'])) {
            return $this->sendError(
                $registerResult['response']['errmsg'] ?? 'Đăng ký tài khoản smart lock thất bại.',
                $registerResult['response'] ?? [],
                $registerResult['status_code'] ?? 400
            );
        }

        $registeredUsername = $registerResult['response']['username'] ?? $request->username;

        try {
            $tokenResult = $service->getAccessToken($request->credentials($registeredUsername));
        } catch (InvalidArgumentException $exception) {
            return $this->sendError($exception->getMessage(), [], 400);
        }

        if (empty($tokenResult['success'])) {
            return $this->sendError(
                $tokenResult['response']['errmsg'] ?? 'Đăng ký thành công nhưng lấy access token smart lock thất bại.',
                [
                    'register_response' => $registerResult['response'] ?? [],
                    'token_response' => $tokenResult['response'] ?? [],
                ],
                $tokenResult['status_code'] ?? 400
            );
        }

        $connection = $this->storeConnectionToken($householder->id, $provider, $tokenResult['response']);

        return $this->sendResponse((new SmartLockRegistrationResource([
            'provider' => $provider,
            'username' => $registeredUsername,
            'password' => $request->password(),
            'connection' => $connection,
            'token_response' => $tokenResult['response'] ?? [],
        ]))->resolve($request), 'Đăng ký tài khoản smart lock và lưu access token thành công.', 201);
    }

    public function getConnectionToken(RegisterSmartLockAccountRequest $request, string $provider)
    {
        $householder = $request->user();

        try {
            $result = SmartLockFactory::make($provider)->getAccessToken($request->credentials());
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

        $connection = $this->storeConnectionToken($householder->id, $provider, $response);

        return $this->sendResponse((new SmartLockConnectionResource([
            'provider' => $provider,
            'connection' => $connection,
            'provider_response' => $response,
        ]))->resolve($request), 'Lấy và lưu access token smart lock thành công.');
    }

    protected function storeConnectionToken(int $householderId, string $provider, array $tokenResponse): IotConnection
    {
        return IotConnection::updateOrCreate(
            [
                'householder_id' => $householderId,
                'provider' => $provider,
            ],
            [
                'access_token' => $tokenResponse['access_token'],
                'refresh_token' => $tokenResponse['refresh_token'] ?? null,
                'expires_at' => !empty($tokenResponse['expires_in']) ? now()->addSeconds((int) $tokenResponse['expires_in']) : null,
                'provider_data' => null,
            ]
        );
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

    protected function operateLock(Request $request, string $provider, int $deviceId, string $action)
    {
        $householderId = $request->user()->id;

        $device = $this->deviceRepository->findActiveDevice($deviceId, $householderId, $provider);

        if (!$device) {
            return $this->sendError('Không tìm thấy thiết bị đang hoạt động để điều khiển.', [], 404);
        }

        $connection = $this->deviceRepository->findConnection($householderId, $provider);

        if (!$connection) {
            return $this->sendError('Chưa có access token smart lock. Vui lòng sync token trước khi điều khiển thiết bị.', [], 422);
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
            return $this->sendError('Chưa có access token smart lock. Vui lòng sync token trước khi thao tác quyền eKey.', [], 422);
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
                $result['response']['errmsg'] ?? 'Thao tác quyền eKey smart lock thất bại.',
                $result['response'] ?? [],
                $statusCode >= 400 ? $statusCode : 400
            );
        }

        return $this->sendResponse([
            'provider' => $provider,
            'action' => $action,
            'key_id' => $keyId,
            'provider_response' => $result['response'] ?? [],
        ], $action === 'freeze' ? 'Khóa quyền eKey thành công.' : 'Mở khóa quyền eKey thành công.');
    }
}
