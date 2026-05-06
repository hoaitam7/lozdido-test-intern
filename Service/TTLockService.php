<?php

namespace Service;

use App\Models\IotConnection;
use App\Models\Device;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Service\Interfaces\SmartLockInterface;
use Illuminate\Support\Facades\Log;

class TTLockService implements SmartLockInterface
{
    protected $config;

    /**
     * Khởi tạo service TTLock với cấu hình hệ thống.
     *
     * @param array $config Cấu hình dùng chung của TTLock như base_url, client_id, client_secret.
     * @return void
     */
    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * Placeholder cho flow tạo account khách thuê bằng API send/ekey của TTLock ở giai đoạn sau.
     *
     * @param mixed $customer Thông tin khách thuê dùng cho flow createAccount sau này.
     * @return array Kết quả tạm thời để đánh dấu flow này chưa được triển khai.
     */
    public function createAccount($customer)
    {
        return [
            'provider' => 'ttlock',
            'action' => 'create_account',
            'customer' => $customer,
            'message' => 'TODO: define createAccount flow for customer later.',
        ];
    }

    public function registerHouseholder(array $data): array
    {
        $payload = $this->buildRegisterPayload($data);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/user/register',
            $payload
        );

        $responseData = $response->json();

        return [
            'provider' => 'ttlock',
            'action' => 'register_householder',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful() && !empty($responseData['username']),
        ];
    }

    /**
     * Lấy access token cloud của TTLock từ tài khoản smart lock đã lưu.
     *
     * @param mixed $owner Nguồn dữ liệu chứa tài khoản TTLock, thường là householder đang đăng nhập.
     * @return array Kết quả trả về từ TTLock gồm request, response, status_code và trạng thái success.
     */
    public function getAccessToken($credentials): array
    {
        $payload = $this->buildAccessTokenPayload($credentials);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/oauth2/token',
            $payload
        );

        $responseData = $response->json();

        return [
            'provider' => 'ttlock',
            'action' => 'get_access_token',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful() && !empty($responseData['access_token']),
        ];
    }

    public function listDevices($connection): array
    {
        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        $payload = [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'pageNo' => 1,
            'pageSize' => 100,
            'date' => round(microtime(true) * 1000),
        ];

        $response = Http::asForm()->get(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/lock/list',
            $payload
        );

        $responseData = $response->json();
        // Log::info('TTLock list devices response', ['response' => $responseData]);
        $locks = is_array($responseData) ? ($responseData['list'] ?? []) : [];

        return [
            'provider' => 'ttlock',
            'action' => 'list_devices',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'devices' => collect($locks)->map(function ($lock) {
                return $this->normalizeDevice($lock);
            })->filter()->values()->all(),
            'status_code' => $response->status(),
            'success' => $response->successful() && is_array($responseData) && array_key_exists('list', $responseData),
        ];
    }

    public function unlockDevice($connection, $device): array
    {
        return $this->sendLockOperationRequest($connection, $device, 'unlock', '/v3/lock/unlock');
    }

    public function lockDevice($connection, $device): array
    {
        return $this->sendLockOperationRequest($connection, $device, 'lock', '/v3/lock/lock');
    }

    public function freezeKey($connection, int $keyId): array
    {
        return $this->sendKeyOperationRequest($connection, $keyId, 'freeze', '/v3/key/freeze');
    }

    public function unfreezeKey($connection, int $keyId): array
    {
        return $this->sendKeyOperationRequest($connection, $keyId, 'unfreeze', '/v3/key/unfreeze');
    }

    ///payloadSource là mảng data gồm: connection, customer, contract
    public function grantAccess($payloadSource, $device)
    {
        //dựng payload
        $payload = $this->buildGrantAccessPayload($payloadSource, $device);

        //gọi API cấp eKey của TTLock
        $response = Http::asForm()->post(
            'https://euapi.ttlock.com/v3/key/send',
            $payload
        );

        $responseData = $response->json(); //responseData sẽ chứa thông tin chi tiết về kết quả cấp eKe
        Log::info('TTLock grant access response', ['response' => $responseData]);
        $isSuccess = $response->successful()
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === 0
            && !empty($responseData['keyId']);

        return [
            'provider' => 'ttlock',
            'action' => 'grant_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $isSuccess,
        ];
    }

    protected function buildGrantAccessPayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu cấp eKey không hợp lệ, dữ liệu là mảng [customer, connection, contract].');
        }

        $customer = $payloadSource['customer'] ?? null;
        $connection = $payloadSource['connection'] ?? null;
        $contract = $payloadSource['contract'] ?? null;

        //lấy token của chủ nhà
        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        //lấy lockId của thiết bị
        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        //xác định receiverUsername (số điện thoại của khách thuê) ||flow SDT đang k hoạt động
        if (!$customer || empty($customer->phone)) {
            throw new InvalidArgumentException('Số điện thoại của khách thuê không hợp lệ để cấp eKey.');
        }

        if (!$contract || !$contract->start_date || !$contract->end_date) {
            throw new InvalidArgumentException('Hợp đồng cần có start_date và end_date để cấp eKey.');
        }

        $receiverUsername = preg_replace('/^0/', '+84', $customer->phone, 1);
        // $receiverUsername = $customer->email;
        Log::info('Normalized receiver username for TTLock eKey', ['original' => $customer->phone, 'normalized' => $receiverUsername]);
        $period = [
            'start_date' => $contract->start_date->startOfDay()->timestamp * 1000,
            'end_date' => $contract->end_date->endOfDay()->timestamp * 1000,
        ];
        Log::info('Calculated access period for TTLock eKey', ['start_date' => $period['start_date'], 'end_date' => $period['end_date']]);

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'receiverUsername' => $receiverUsername, //số điện thoại khách thuê
            'keyName' => $customer->name,
            'startDate' => $period['start_date'],
            'endDate' => $period['end_date'],
            'remoteEnable' => 1, //luôn cho phép mở khóa từ xa khi cấp eKey
            'createUser' => 1, // tự động tạo tài khoản nếu chưa tồn tại
            'date' => round(microtime(true) * 1000),
        ];
    }


    /**
     * Build payload đúng chuẩn của TTLock để gọi API oauth2/token.
     *
     * @param mixed $owner Nguồn dữ liệu chứa tài khoản TTLock cần lấy access token.
     * @return array Payload cuối cùng theo đúng format TTLock yêu cầu.
     */
    protected function buildAccessTokenPayload($credentials): array
    {
        if (!is_array($credentials)) {
            throw new InvalidArgumentException('TTLock credentials must be an array.');
        }

        if (empty($credentials['username']) || empty($credentials['password'])) {
            throw new InvalidArgumentException('Username and password are required to sync TTLock token.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'clientSecret' => $this->config['client_secret'] ?? null,
            'username' => $credentials['username'],
            'password' => md5($credentials['password']),
        ];
    }

    protected function buildRegisterPayload($credentials): array
    {
        if (!is_array($credentials)) {
            throw new InvalidArgumentException('TTLock register credentials must be an array.');
        }

        if (empty($credentials['username']) || empty($credentials['password'])) {
            throw new InvalidArgumentException('Username and password are required to register TTLock householder account.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'clientSecret' => $this->config['client_secret'] ?? null,
            'username' => $credentials['username'],
            'password' => md5($credentials['password']),
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function normalizeDevice(array $lock): ?array
    {
        if (empty($lock['lockId'])) {
            return null;
        }

        return [
            'provider' => Device::PROVIDER_TTLOCK,
            'lockId' => (string) $lock['lockId'],
            'device_name' => $lock['lockAlias'] ?? $lock['lockName'] ?? ('TTLock ' . $lock['lockId']),
        ];
    }

    protected function sendLockOperationRequest($connection, $device, string $action, string $endpoint): array
    {
        $payload = $this->buildLockOperationPayload($connection, $device);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . $endpoint,
            $payload
        );

        $responseData = $response->json();
        $isSuccess = $response->successful()
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === 0;

        return [
            'provider' => 'ttlock',
            'action' => $action . '_device',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $isSuccess,
        ];
    }

    protected function buildLockOperationPayload($connection, $device): array
    {
        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function sendKeyOperationRequest($connection, int $keyId, string $action, string $endpoint): array
    {
        $payload = $this->buildKeyOperationPayload($connection, $keyId);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . $endpoint,
            $payload
        );

        $responseData = $response->json();
        $isSuccess = $response->successful()
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === 0;

        return [
            'provider' => 'ttlock',
            'action' => $action . '_key',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $isSuccess,
        ];
    }

    protected function buildKeyOperationPayload($connection, int $keyId): array
    {
        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if ($keyId <= 0) {
            throw new InvalidArgumentException('TTLock keyId is invalid.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'keyId' => $keyId,
            'date' => round(microtime(true) * 1000),
        ];
    }

    public function revokeAccess($customer, $device)
    {
        $payload = $this->buildDeleteKeyPayload($customer);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/key/delete',
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock delete key response', ['response' => $responseData]);

        $isSuccess = $response->successful()
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === 0;

        return [
            'provider' => 'ttlock',
            'action' => 'revoke_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $isSuccess,
        ];
    }

    protected function buildDeleteKeyPayload($payloadSource): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Du lieu thu hoi eKey khong hop le, du lieu la mang [connection, smart_lock, contract, customer].');
        }

        $connection = $payloadSource['connection'] ?? null;
        $smartLock = $payloadSource['smart_lock'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$smartLock || empty($smartLock->key_id)) {
            throw new InvalidArgumentException('TTLock keyId not found on smart lock record.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'keyId' => (int) $smartLock->key_id,
            'date' => round(microtime(true) * 1000),
        ];
    }
}
