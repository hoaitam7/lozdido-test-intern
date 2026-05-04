# Phần 5: Thiết Kế Class / Interface

---

## 5.1 SmartLockInterface — Contract Layer

```php
<?php

namespace Service\Interfaces;

/**
 * Contract chuẩn mà mọi Smart Lock provider phải implement.
 *
 * Nguyên tắc thiết kế:
 * - Mỗi method trả về array với cấu trúc chuẩn hóa
 * - Các method không liên quan đến provider cụ thể
 * - Type hint sử dụng mixed để linh hoạt với nhiều provider
 *   (Xem đề xuất dùng DTO ở Phần 9 để type-safe hơn)
 */
interface SmartLockInterface
{
    /**
     * Đăng ký tài khoản Smart Lock cho chủ trọ trên hệ thống provider.
     * Kết quả thành công phải có 'success' => true và 'response' chứa username đã tạo.
     */
    public function registerHouseholder(array $data): array;

    /**
     * Lấy OAuth2 Access Token từ provider.
     * Kết quả thành công phải có 'success' => true và 'response.access_token'.
     */
    public function getAccessToken($owner): array;

    /**
     * Lấy danh sách thiết bị từ provider và normalize về format chuẩn.
     * Kết quả phải có 'devices' là array các device đã normalize.
     */
    public function listDevices($connection): array;

    /**
     * Gửi lệnh mở khóa đến thiết bị qua Cloud API.
     */
    public function unlockDevice($connection, $device): array;

    /**
     * Gửi lệnh khóa thiết bị qua Cloud API.
     */
    public function lockDevice($connection, $device): array;

    /**
     * Đóng băng eKey — tạm thời vô hiệu hóa quyền truy cập.
     */
    public function freezeKey($connection, int $keyId): array;

    /**
     * Mở đóng băng eKey — khôi phục quyền truy cập.
     */
    public function unfreezeKey($connection, int $keyId): array;

    /**
     * Tạo tài khoản/định danh cho khách thuê trên hệ thống provider.
     * TTLock: tự động xử lý trong grantAccess() với createUser=1.
     */
    public function createAccount($customer);

    /**
     * Cấp quyền mở khóa (eKey) cho khách thuê.
     * Kết quả thành công phải có 'success' => true và 'response.keyId'.
     */
    public function grantAccess($customer, $device);

    /**
     * Thu hồi quyền mở khóa của khách thuê.
     */
    public function revokeAccess($customer, $device);
}
```

---

## 5.2 TTLockService — Provider Implementation

### 5.2.1 Cấu Trúc Class

```
TTLockService
│
├── Lifecycle methods (implements SmartLockInterface)
│   ├── registerHouseholder()     → POST /v3/user/register
│   ├── getAccessToken()          → POST /oauth2/token
│   ├── listDevices()             → GET /v3/lock/list
│   ├── unlockDevice()            → POST /v3/lock/unlock
│   ├── lockDevice()              → POST /v3/lock/lock
│   ├── freezeKey()               → POST /v3/key/freeze
│   ├── unfreezeKey()             → POST /v3/key/unfreeze
│   ├── grantAccess()             → POST /v3/key/send
│   └── revokeAccess()            → POST /v3/key/delete
│
├── Template Method helpers (protected)
│   ├── sendLockOperationRequest() → Template cho unlock/lock
│   ├── sendKeyOperationRequest()  → Template cho freeze/unfreeze
│   ├── buildLockOperationPayload()
│   ├── buildKeyOperationPayload()
│   ├── buildGrantAccessPayload()
│   ├── buildDeleteKeyPayload()
│   ├── buildRegisterPayload()
│   └── buildAccessTokenPayload()
│
└── Account resolution helpers (protected)
    ├── resolveConfig()             → Merge app config + householder credentials
    ├── resolveSmartLockAccount()   → Tìm smartlock_account từ nhiều nguồn
    ├── extractAccountFromSource()  → Dispatcher (model/array/object)
    ├── extractAccountFromArray()
    ├── extractAccountFromObject()
    ├── normalizeAccount()          → Chuẩn hóa về {username, password, provider}
    └── normalizeDevice()           → Chuẩn hóa lock response về Device format
```

### 5.2.2 Template Method Pattern

TTLockService ứng dụng Template Method pattern cho các operation tương tự nhau:

```php
// Template method — xử lý chung
protected function sendLockOperationRequest($connection, $device, string $action, string $endpoint): array
{
    $payload = $this->buildLockOperationPayload($connection, $device);

    $response = Http::asForm()->post(
        rtrim($this->config['base_url'], '/') . $endpoint,
        $payload
    );

    $responseData = $response->json();
    $isSuccess = $response->successful()
        && is_array($responseData)
        && isset($responseData['errcode'])
        && (int) $responseData['errcode'] === 0;

    return [
        'provider'    => 'ttlock',
        'action'      => $action . '_device',
        'request'     => $payload,
        'response'    => is_array($responseData) ? $responseData : [],
        'status_code' => $response->status(),
        'success'     => $isSuccess,
    ];
}

// Concrete implementations chỉ truyền endpoint khác nhau
public function unlockDevice($connection, $device): array
{
    return $this->sendLockOperationRequest($connection, $device, 'unlock', '/v3/lock/unlock');
}

public function lockDevice($connection, $device): array
{
    return $this->sendLockOperationRequest($connection, $device, 'lock', '/v3/lock/lock');
}
```

**Lợi ích:** Khi cần thêm retry logic hay logging vào lock operations, chỉ sửa một chỗ trong template method.

---

### 5.2.3 Account Resolution Strategy

TTLock cần credentials của chủ trọ (không phải của app) để lấy access token. Vấn đề là credentials có thể đến từ nhiều nguồn khác nhau:

```
Nguồn có thể có smartlock_account:
  ├── Householder model  → $householder->getSmartLockAccount('ttlock')
  ├── Array với key 'householder' → $data['householder']->smartlock_account
  ├── Array với key 'smartlock_account' → $data['smartlock_account']
  └── Object với thuộc tính 'smartlock_account'
```

Giải pháp: Chain of Responsibility pattern trong `resolveSmartLockAccount()`:

```php
protected function extractAccountFromSource($source): ?array
{
    if ($source instanceof Householder) {
        return $this->normalizeAccount($source->getSmartLockAccount('ttlock'));
    }

    if (is_array($source))  { return $this->extractAccountFromArray($source);  }
    if (is_object($source)) { return $this->extractAccountFromObject($source); }

    return null;
}
```

**Trade-off:** Linh hoạt nhưng khó trace. Nên refactor sang explicit DTO sau.

---

## 5.3 SmartLockFactory — Service Resolver

```php
class SmartLockFactory
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Static helper — shortcut cho code không muốn inject Factory.
     * Lưu ý: Dùng app() helper → Factory phải đã được register trong Provider.
     */
    public static function make(string $deviceType): SmartLockInterface
    {
        return app(self::class)->resolve($deviceType);
    }

    /**
     * Resolve service class từ config, validate interface, trả về singleton.
     */
    public function resolve(string $deviceType): SmartLockInterface
    {
        $serviceClass = config("smartlock.drivers.{$deviceType}");

        if (!$serviceClass) {
            throw new InvalidArgumentException(
                "Unsupported smart lock driver [{$deviceType}]."
            );
        }

        $service = $this->app->make($serviceClass);

        if (!$service instanceof SmartLockInterface) {
            throw new InvalidArgumentException(
                "Driver [{$deviceType}] must implement SmartLockInterface."
            );
        }

        return $service;
    }
}
```

**Nhận xét về `static make()`:** Đây là convenience method nhưng tạo ra hidden dependency vào service container. Trong môi trường test, cần `app()->bind()` trước khi gọi. Nên inject `SmartLockFactory` qua constructor khi có thể.

---

## 5.4 SmartLockServiceProvider — Container Registration

```php
class SmartLockServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Mỗi provider service là singleton — config không đổi trong runtime
        $this->app->singleton(TTLockService::class, function () {
            return new TTLockService(config('services.ttlock'));
        });

        $this->app->singleton(TuyaService::class, function () {
            return new TuyaService(config('services.tuya'));
        });

        // Factory singleton — nhận $app để resolve từ container
        $this->app->singleton(SmartLockFactory::class, function ($app) {
            return new SmartLockFactory($app);
        });
    }
}
```

---

## 5.5 Controller Layer

### SmartLockController — Responsibilities

```
SmartLockController
├── registerHouseholder()     → Đăng ký TK TTLock + persist smartlock_account
├── updateHouseholderAccount()→ Cập nhật credentials TTLock đã lưu
├── getConnectionToken()      → Lấy OAuth2 token + upsert iot_connections
├── unlock()                  → Delegate sang operateLock('unlock')
├── lock()                    → Delegate sang operateLock('lock')
├── freezeKey()               → Delegate sang operateKey('freeze')
├── unfreezeKey()             → Delegate sang operateKey('unfreeze')
│
├── operateLock() [protected] → Template: validate device/connection → call service
├── operateKey()  [protected] → Template: validate connection → call service
└── persistSmartLockAccount() [protected] → Cập nhật smartlock_account qua Repository
```

### DeviceController — Responsibilities

```
DeviceController
├── index()       → Lấy thiết bị từ DB nội bộ (không gọi provider)
├── sync()        → Gọi listDevices() + syncDevices() qua Repository
├── assignBlock() → Validate block ownership + update device.block_id
└── assignRoom()  → Validate room ownership + update device.room_id
```

---

## 5.6 Repository Layer

### DeviceRepositoryInterface

```php
interface DeviceRepositoryInterface
{
    public function getAll(int $householderId, string $provider, ?string $status): Collection;
    public function findById(int $deviceId, int $householderId, string $provider): ?Device;
    public function findActiveDevice(int $deviceId, int $householderId, string $provider): ?Device;
    public function findConnection(int $householderId, string $provider): ?IotConnection;
    public function syncDevices(int $householderId, string $provider, array $devices): Collection;
    public function assignToBlock(Device $device, int $blockId): Device;
    public function assignToRoom(Device $device, int $roomId): Device;
}
```

**Quan trọng:** `findConnection()` nằm trong `DeviceRepository` vì thường dùng chung context với device operations. Về lâu dài nên tách ra `IotConnectionRepository` riêng.

---

## 5.7 Tóm Tắt Design Pattern Đang Dùng

| Pattern | Áp dụng ở đâu | Mục đích |
|---------|--------------|----------|
| **Interface/Contract** | SmartLockInterface | Định nghĩa contract cho tất cả provider |
| **Factory Method** | SmartLockFactory | Tạo instance service theo driver name |
| **Singleton** | ServiceProvider bindings | Tránh tạo instance nhiều lần |
| **Repository** | DeviceRepository, HouseholderRepository | Tách logic DB access khỏi business logic |
| **Template Method** | sendLockOperationRequest, sendKeyOperationRequest | Tái sử dụng flow xử lý response giống nhau |
| **Dependency Injection** | Constructor injection | Loose coupling, testability |
| **Config-driven** | smartlock.php drivers | Open/Closed — thêm driver không sửa code |
| **Chain of Responsibility** | resolveSmartLockAccount | Xử lý nhiều nguồn dữ liệu theo thứ tự ưu tiên |
| **Adapter** | TuyaService (stub) | Cùng interface, implementation khác nhau |
