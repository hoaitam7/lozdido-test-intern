<?php

namespace Service;

use App\Models\Device;
use App\Models\IotConnection;
use App\Models\SmartLock;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Service\Interfaces\SmartLockInterface;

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
     * @param mixed $credentials Nguồn dữ liệu chứa tài khoản TTLock.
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

    public function grantAccess($payloadSource, $device)
    {
        $payload = $this->buildGrantAccessPayload($payloadSource, $device);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/key/send',
            $payload
        );

        $responseData = $response->json();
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

    // Thêm thẻ từ
    public function grantCardAccess($payloadSource, $device)
    {
        $payload = $this->buildGrantCardAccessPayload($payloadSource, $device);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/identityCard/add',
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock grant card access response', ['response' => $responseData]);

        return [
            'provider' => 'ttlock',
            'action' => 'grant_card_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful()
                && is_array($responseData)
                && !empty($responseData['cardId']),
        ];
    }

    public function freezeCardAccess($payloadSource, $device)
    {
        $payload = $this->buildChangeCardPeriodPayload($payloadSource, $device, 'freeze');

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/identityCard/changePeriod',
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock freeze card access response', ['response' => $responseData]);

        return [
            'provider' => 'ttlock',
            'action' => 'freeze_card_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful()
                && is_array($responseData)
                && isset($responseData['errcode'])
                && (int) $responseData['errcode'] === 0,
        ];
    }

    public function grantPasscodeAccess($payloadSource, $device)
    {
        $payload = $this->buildGrantPasscodeAccessPayload($payloadSource, $device);
        $attempts = 0;

        do {
            $response = Http::asForm()->post(
                rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/keyboardPwd/get',
                $payload
            );

            $responseData = $response->json();
            $attempts++;

            if (!$this->shouldRetryPasscodePeriod($responseData, $attempts)) {
                break;
            }

            $payload['startDate'] += 3600000;
        } while ($payload['startDate'] < $payload['endDate']);

        Log::info('TTLock grant passcode access response', [
            'attempts' => $attempts,
            'response' => $responseData,
        ]);

        return [
            'provider' => 'ttlock',
            'action' => 'grant_passcode_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful()
                && is_array($responseData)
                && !empty($responseData['keyboardPwd'])
                && !empty($responseData['keyboardPwdId']),
        ];
    }

    public function grantTemporaryPasscode($payloadSource, $device)
    {
        $payload = $this->buildTemporaryPasscodePayload($payloadSource, $device);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/keyboardPwd/add',
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock grant temporary passcode response', [
            'response' => $responseData,
        ]);

        if (is_array($responseData) && !empty($responseData['keyboardPwdId'])) {
            $responseData['keyboardPwd'] = $payload['keyboardPwd'];
        }

        return [
            'provider' => 'ttlock',
            'action' => 'grant_temporary_passcode',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful()
                && is_array($responseData)
                && !empty($responseData['keyboardPwdId']),
        ];
    }

    protected function shouldRetryPasscodePeriod($responseData, int $attempts): bool
    {
        return $attempts < 6
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === -1026;
    }

    public function unfreezeCardAccess($payloadSource, $device)
    {
        $payload = $this->buildChangeCardPeriodPayload($payloadSource, $device, 'unfreeze');

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/identityCard/changePeriod',
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock unfreeze card access response', ['response' => $responseData]);

        return [
            'provider' => 'ttlock',
            'action' => 'unfreeze_card_access',
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $response->successful()
                && is_array($responseData)
                && isset($responseData['errcode'])
                && (int) $responseData['errcode'] === 0,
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

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$customer || empty($customer->phone)) {
            throw new InvalidArgumentException('Số điện thoại của khách thuê không hợp lệ để cấp eKey.');
        }

        if (!$contract || !$contract->start_date || !$contract->end_date) {
            throw new InvalidArgumentException('Hợp đồng cần có start_date và end_date để cấp eKey.');
        }

        $receiverUsername = preg_replace('/^0/', '+84', $customer->phone, 1);
        Log::info('Normalized receiver username for TTLock eKey', ['original' => $customer->phone, 'normalized' => $receiverUsername]);

        $period = $this->buildContractPeriod($contract);
        Log::info('Calculated access period for TTLock eKey', $period);

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'receiverUsername' => $receiverUsername,
            'keyName' => $customer->name,
            'startDate' => $period['start_date'],
            'endDate' => $period['end_date'],
            'remoteEnable' => 1,
            'createUser' => 1,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildGrantCardAccessPayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu cấp thẻ từ không hợp lệ, dữ liệu là mảng [customer, connection, contract].');
        }

        $customer = $payloadSource['customer'] ?? null;
        $connection = $payloadSource['connection'] ?? null;
        $contract = $payloadSource['contract'] ?? null;
        $credentialNumber = $payloadSource['credential_number'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$customer) {
            throw new InvalidArgumentException('Không tìm thấy khách thuê để cấp thẻ từ.');
        }

        if (!$contract || !$contract->start_date || !$contract->end_date) {
            throw new InvalidArgumentException('Hợp đồng cần có start_date và end_date để cấp thẻ từ.');
        }

        if (blank($credentialNumber)) {
            throw new InvalidArgumentException('Thiếu credential_number để cấp thẻ từ.');
        }

        $period = $this->buildGatewayCredentialPeriod($contract);
        Log::info('Calculated access period for TTLock card', $period);

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'cardNumber' => (string) $credentialNumber,
            'cardName' => $customer->name,
            'startDate' => $period['start_date'],
            'endDate' => $period['end_date'],
            'addType' => 2,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildGrantPasscodeAccessPayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu cấp passcode không hợp lệ, dữ liệu là mảng [customer, connection, contract].');
        }

        $customer = $payloadSource['customer'] ?? null;
        $connection = $payloadSource['connection'] ?? null;
        $contract = $payloadSource['contract'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$customer) {
            throw new InvalidArgumentException('Không tìm thấy khách thuê để cấp passcode.');
        }

        if (!$contract || !$contract->start_date || !$contract->end_date) {
            throw new InvalidArgumentException('Hợp đồng cần có start_date và end_date để cấp passcode.');
        }

        $period = $this->buildPasscodeContractPeriod($contract);
        Log::info('Calculated access period for TTLock passcode', $period);

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'keyboardPwdVersion' => (int) ($payloadSource['keyboard_pwd_version'] ?? 4),
            'keyboardPwdType' => 3,
            'keyboardPwdName' => $customer->name,
            'startDate' => $period['start_date'],
            'endDate' => $period['end_date'],
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildTemporaryPasscodePayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu cấp passcode 24 giờ không hợp lệ, dữ liệu là mảng [connection, name].');
        }

        $connection = $payloadSource['connection'] ?? null;
        $name = $payloadSource['name'] ?? 'Passcode 24 giờ';

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        $startDate = now();
        $endDate = $startDate->copy()->addDay();

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'keyboardPwd' => (string) random_int(100000, 999999),
            'keyboardPwdName' => $name,
            'startDate' => $startDate->timestamp * 1000,
            'endDate' => $endDate->timestamp * 1000,
            'addType' => 2,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildChangeCardPeriodPayload($payloadSource, $device, string $action): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu đổi thời hạn thẻ từ không hợp lệ, dữ liệu là mảng [connection, smart_lock, contract].');
        }

        $connection = $payloadSource['connection'] ?? null;
        $smartLock = $payloadSource['smart_lock'] ?? null;
        $contract = $payloadSource['contract'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$smartLock || empty($smartLock->key_id)) {
            throw new InvalidArgumentException('TTLock cardId not found on smart lock record.');
        }

        if (!$contract || !$contract->start_date || !$contract->end_date) {
            throw new InvalidArgumentException('Hợp đồng cần có start_date và end_date để đổi thời hạn thẻ từ.');
        }

        $period = $this->buildContractPeriod($contract);
        $currentTime = round(microtime(true) * 1000);

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'cardId' => (int) $smartLock->key_id,
            'startDate' => $period['start_date'],
            'endDate' => $action === 'freeze' ? $currentTime - 1000 : $period['end_date'],
            'changeType' => 2,
            'date' => $currentTime,
        ];
    }

    protected function buildContractPeriod($contract): array
    {
        return [
            'start_date' => $contract->start_date->startOfDay()->timestamp * 1000,
            'end_date' => $contract->end_date->endOfDay()->timestamp * 1000,
        ];
    }

    protected function buildPasscodeContractPeriod($contract): array
    {
        $startDate = $contract->start_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($startDate->lt($today)) {
            $startDate = $today;
        }

        return [
            'start_date' => $startDate->timestamp * 1000,
            'end_date' => $contract->end_date->copy()->addDay()->startOfDay()->timestamp * 1000,
        ];
    }

    protected function buildGatewayCredentialPeriod($contract): array
    {
        $startDate = $contract->start_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($startDate->lt($today)) {
            $startDate = $today;
        }

        return [
            'start_date' => $startDate->timestamp * 1000,
            'end_date' => $contract->end_date->copy()->endOfDay()->timestamp * 1000,
        ];
    }

    /**
     * Build payload đúng chuẩn của TTLock để gọi API oauth2/token.
     *
     * @param mixed $credentials Nguồn dữ liệu chứa tài khoản TTLock cần lấy access token.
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

    public function revokeAccess($payloadSource, $device)
    {
        $smartLock = is_array($payloadSource) ? ($payloadSource['smart_lock'] ?? null) : null;
        $unlockType = $smartLock->unlock_type ?? SmartLock::UNLOCK_TYPE_EKEY;

        if ($unlockType === SmartLock::UNLOCK_TYPE_CARD) {
            $payload = $this->buildDeleteCardPayload($payloadSource, $device);
            $endpoint = '/v3/identityCard/delete';
        } elseif ($unlockType === SmartLock::UNLOCK_TYPE_PASSCODE) {
            $payload = $this->buildDeletePasscodePayload($payloadSource, $device);
            $endpoint = '/v3/keyboardPwd/delete';
        } else {
            $payload = $this->buildDeleteKeyPayload($payloadSource);
            $endpoint = '/v3/key/delete';
        }

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . $endpoint,
            $payload
        );

        $responseData = $response->json();
        Log::info('TTLock revoke access response', [
            'unlock_type' => $unlockType,
            'response' => $responseData,
        ]);

        if ($unlockType === SmartLock::UNLOCK_TYPE_PASSCODE && !$this->isSuccessfulProviderResponse($response, $responseData)) {
            $fallbackPayload = $this->buildExpirePasscodePayload($payloadSource, $device);
            $fallbackResponse = Http::asForm()->post(
                rtrim($this->config['base_url'] ?? 'https://euapi.ttlock.com', '/') . '/v3/keyboardPwd/change',
                $fallbackPayload
            );
            $fallbackResponseData = $fallbackResponse->json();

            Log::info('TTLock expire passcode fallback response', [
                'response' => $fallbackResponseData,
            ]);

            if ($this->isSuccessfulProviderResponse($fallbackResponse, $fallbackResponseData)) {
                return [
                    'provider' => 'ttlock',
                    'action' => 'expire_passcode_access',
                    'request' => $fallbackPayload,
                    'response' => is_array($fallbackResponseData) ? $fallbackResponseData : [],
                    'status_code' => $fallbackResponse->status(),
                    'success' => true,
                ];
            }
        }

        $isSuccess = $this->isSuccessfulProviderResponse($response, $responseData);

        return [
            'provider' => 'ttlock',
            'action' => $unlockType === SmartLock::UNLOCK_TYPE_CARD
                ? 'revoke_card_access'
                : ($unlockType === SmartLock::UNLOCK_TYPE_PASSCODE ? 'revoke_passcode_access' : 'revoke_access'),
            'request' => $payload,
            'response' => is_array($responseData) ? $responseData : [],
            'status_code' => $response->status(),
            'success' => $isSuccess,
        ];
    }

    protected function isSuccessfulProviderResponse($response, $responseData): bool
    {
        return $response->successful()
            && is_array($responseData)
            && isset($responseData['errcode'])
            && (int) $responseData['errcode'] === 0;
    }

    protected function buildDeleteKeyPayload($payloadSource): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu thu hồi eKey không hợp lệ, dữ liệu là mảng [connection, smart_lock, contract, customer].');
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

    protected function buildDeleteCardPayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu thu hồi thẻ từ không hợp lệ, dữ liệu là mảng [connection, smart_lock, contract, customer].');
        }

        $connection = $payloadSource['connection'] ?? null;
        $smartLock = $payloadSource['smart_lock'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$smartLock || empty($smartLock->key_id)) {
            throw new InvalidArgumentException('TTLock cardId not found on smart lock record.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'cardId' => (int) $smartLock->key_id,
            'deleteType' => 2,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildDeletePasscodePayload($payloadSource, $device): array
    {
        if (!is_array($payloadSource)) {
            throw new InvalidArgumentException('Dữ liệu thu hồi passcode không hợp lệ, dữ liệu là mảng [connection, smart_lock, contract, customer].');
        }

        $connection = $payloadSource['connection'] ?? null;
        $smartLock = $payloadSource['smart_lock'] ?? null;

        if (!$connection instanceof IotConnection || empty($connection->access_token)) {
            throw new InvalidArgumentException('TTLock connection token not found.');
        }

        if (!$device instanceof Device || empty($device->lockId)) {
            throw new InvalidArgumentException('TTLock device lockId not found.');
        }

        if (!$smartLock || empty($smartLock->key_id)) {
            throw new InvalidArgumentException('TTLock keyboardPwdId not found on smart lock record.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'accessToken' => $connection->access_token,
            'lockId' => (int) $device->lockId,
            'keyboardPwdId' => (int) $smartLock->key_id,
            'deleteType' => 2,
            'date' => round(microtime(true) * 1000),
        ];
    }

    protected function buildExpirePasscodePayload($payloadSource, $device): array
    {
        $payload = $this->buildDeletePasscodePayload($payloadSource, $device);
        $currentHour = now()->startOfHour();

        return [
            'clientId' => $payload['clientId'],
            'accessToken' => $payload['accessToken'],
            'lockId' => $payload['lockId'],
            'keyboardPwdId' => $payload['keyboardPwdId'],
            'keyboardPwdName' => 'Expired passcode',
            'startDate' => $currentHour->copy()->subHour()->timestamp * 1000,
            'endDate' => $currentHour->timestamp * 1000,
            'changeType' => 2,
            'date' => round(microtime(true) * 1000),
        ];
    }
}
