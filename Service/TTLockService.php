<?php

namespace Service;

use App\Models\Householder;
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

    /**
     * Gọi API register của TTLock để tạo tài khoản smart lock cho householder.
     *
     * @param array $data Dữ liệu đầu vào gồm username/password để tạo tài khoản TTLock cho householder.
     * @return array Kết quả trả về từ TTLock gồm request, response, status_code và trạng thái success.
     */
    public function registerHouseholder(array $data): array
    {
        $payload = $this->buildRegisterPayload($data);

        $response = Http::asForm()->post(
            rtrim($this->config['base_url'], '/') . '/v3/user/register',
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
    public function getAccessToken($owner): array
    {
        $payload = $this->buildAccessTokenPayload($owner);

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
     * Placeholder cho flow thu hồi quyền mở khóa thật sự của TTLock ở giai đoạn sau.
     *
     * @param mixed $customer Thông tin customer cần bị thu hồi quyền.
     * @param mixed $device Thông tin thiết bị smart lock cần thu hồi quyền.
     * @return array Dữ liệu tạm thời phục vụ định nghĩa flow sau này.
     */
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

    /**
     * Ghép cấu hình hệ thống với tài khoản smart lock riêng của householder trước khi gọi API cần xác thực.
     *
     * @param mixed ...$sources Các nguồn dữ liệu có thể chứa thông tin householder hoặc smartlock_account.
     * @return array Cấu hình hoàn chỉnh dùng để gọi các API xác thực của TTLock.
     */
    protected function resolveConfig(...$sources): array
    {
        $account = $this->resolveSmartLockAccount(...$sources);

        return array_merge($this->config, [
            'provider' => 'ttlock',
            'username' => $account['username'],
            'password' => $account['password'],
        ]);
    }

    /**
     * Dò tìm thông tin smartlock_account từ nhiều nguồn dữ liệu liên quan.
     *
     * @param mixed ...$sources Các nguồn dữ liệu như householder, room, block hoặc object lồng nhau.
     * @return array Thông tin tài khoản smart lock đã được tìm thấy và chuẩn hóa.
     */
    protected function resolveSmartLockAccount(...$sources): array
    {
        foreach ($sources as $source) {
            $account = $this->extractAccountFromSource($source);

            if ($account) {
                return $account;
            }
        }

        throw new InvalidArgumentException('TTLock account not found on householder.');
    }

    /**
     * Xác định kiểu dữ liệu đầu vào để bóc tách smartlock_account đúng cách.
     *
     * @param mixed $source Nguồn dữ liệu đầu vào có thể là model, object, array hoặc null.
     * @return array|null Thông tin tài khoản smart lock nếu tìm thấy, ngược lại trả về null.
     */
    protected function extractAccountFromSource($source): ?array
    {
        if (!$source) {
            return null;
        }

        if ($source instanceof Householder) {
            return $this->normalizeAccount($source->getSmartLockAccount('ttlock'));
        }

        if (is_array($source)) {
            return $this->extractAccountFromArray($source);
        }

        if (is_object($source)) {
            return $this->extractAccountFromObject($source);
        }

        return null;
    }

    /**
     * Lấy smart lock account khi nguồn dữ liệu đầu vào đang ở dạng array.
     *
     * @param array $source Mảng dữ liệu có thể chứa smartlock_account hoặc object liên quan dạng lồng nhau.
     * @return array|null Thông tin tài khoản smart lock nếu tìm thấy, ngược lại trả về null.
     */
    protected function extractAccountFromArray(array $source): ?array
    {
        if (isset($source['smartlock_account'])) {
            $account = $this->normalizeAccount($source['smartlock_account']);

            if ($account) {
                return $account;
            }
        }

        foreach (['householder', 'room', 'block'] as $key) {
            if (isset($source[$key])) {
                $account = $this->extractAccountFromSource($source[$key]);

                if ($account) {
                    return $account;
                }
            }
        }

        return null;
    }

    /**
     * Lấy smart lock account khi nguồn dữ liệu đầu vào đang ở dạng object hoặc model.
     *
     * @param mixed $source Object hoặc model có thể chứa smartlock_account hay quan hệ liên quan.
     * @return array|null Thông tin tài khoản smart lock nếu tìm thấy, ngược lại trả về null.
     */
    protected function extractAccountFromObject($source): ?array
    {
        if (isset($source->smartlock_account)) {
            $account = $this->normalizeAccount($source->smartlock_account);

            if ($account) {
                return $account;
            }
        }

        foreach (['householder', 'room', 'block'] as $relation) {
            if (isset($source->{$relation})) {
                $account = $this->extractAccountFromSource($source->{$relation});

                if ($account) {
                    return $account;
                }
            }
        }

        return null;
    }

    /**
     * Chuẩn hóa cấu trúc smartlock_account về format thống nhất trước khi sử dụng.
     *
     * @param mixed $account Dữ liệu smartlock_account lấy ra từ DB hoặc từ object liên quan.
     * @return array|null Mảng đã chuẩn hóa gồm username/password/provider hoặc null nếu dữ liệu không hợp lệ.
     */
    protected function normalizeAccount($account): ?array
    {
        if (!is_array($account) || empty($account)) {
            return null;
        }

        if (isset($account['ttlock']) && is_array($account['ttlock'])) {
            $account = $account['ttlock'];
        }

        if (
            empty($account['username']) ||
            empty($account['password']) ||
            (isset($account['provider']) && $account['provider'] !== 'ttlock')
        ) {
            return null;
        }

        return [
            'username' => $account['username'],
            'password' => $account['password'],
            'provider' => $account['provider'] ?? 'ttlock',
        ];
    }

    /**
     * Build payload đúng chuẩn của TTLock để gọi API register householder.
     *
     * @param array $householder Dữ liệu đầu vào của householder gồm username và password trước khi gửi sang TTLock.
     * @return array Payload cuối cùng theo đúng format TTLock yêu cầu.
     */
    protected function buildRegisterPayload($householder): array
    {
        if (!is_array($householder)) {
            throw new InvalidArgumentException('Householder data for TTLock register must be an array.');
        }

        if (empty($householder['username']) || empty($householder['password'])) {
            throw new InvalidArgumentException('Username and password are required to register TTLock householder account.');
        }

        return [
            'clientId' => $this->config['client_id'] ?? null,
            'clientSecret' => $this->config['client_secret'] ?? null,
            'username' => $householder['username'],
            'password' => md5($householder['password']),
            'date' => round(microtime(true) * 1000),
        ];
    }

    /**
     * Build payload đúng chuẩn của TTLock để gọi API oauth2/token.
     *
     * @param mixed $owner Nguồn dữ liệu chứa tài khoản TTLock cần lấy access token.
     * @return array Payload cuối cùng theo đúng format TTLock yêu cầu.
     */
    protected function buildAccessTokenPayload($owner): array
    {
        $config = $this->resolveConfig($owner);

        return [
            'clientId' => $config['client_id'] ?? null,
            'clientSecret' => $config['client_secret'] ?? null,
            'username' => $config['username'],
            'password' => md5($config['password']),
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
