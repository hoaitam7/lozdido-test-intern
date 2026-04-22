<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterSmartLockAccountRequest;
use App\Models\Householder;
use App\Models\IotConnection;
use App\Repositories\Interfaces\HouseholderRepositoryInterface;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Service\SmartLockFactory;

class SmartLockController extends Controller
{
    /** @var HouseholderRepositoryInterface */
    protected $householderRepository;

    public function __construct(HouseholderRepositoryInterface $householderRepository)
    {
        $this->householderRepository = $householderRepository;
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
