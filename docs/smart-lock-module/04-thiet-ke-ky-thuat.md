# Phần 4: Thiết Kế Kỹ Thuật Chi Tiết

---

## 4.1 Cấu Trúc Thư Mục

```
intern-iot-smart-lock/
│
├── Service/                              ← Smart Lock Service Layer (custom namespace)
│   ├── Interfaces/
│   │   └── SmartLockInterface.php        ← Contract/Interface chung
│   ├── TTLockService.php                 ← TTLock implementation (production)
│   ├── TuyaService.php                   ← Tuya stub (future)
│   └── SmartLockFactory.php             ← Provider resolver/factory
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── SmartLockController.php   ← Auth, token, lock/unlock, key management
│   │   │   └── DeviceController.php      ← Sync, list, assign device
│   │   ├── Requests/
│   │   │   ├── RegisterSmartLockAccountRequest.php
│   │   │   ├── AssignDeviceToBlockRequest.php
│   │   │   └── AssignDeviceToRoomRequest.php
│   │   └── Resources/
│   │       └── DeviceResource.php
│   │
│   ├── Models/
│   │   ├── Householder.php               ← User entity (chủ trọ), lưu smartlock_account
│   │   ├── IotConnection.php             ← OAuth2 token per provider
│   │   ├── Device.php                    ← Thiết bị smart lock đã đồng bộ
│   │   ├── SmartLock.php                 ← Access record (eKey) của khách thuê
│   │   ├── Room.php
│   │   ├── Block.php
│   │   ├── Contract.php
│   │   └── Customer.php
│   │
│   ├── Repositories/
│   │   ├── Interfaces/
│   │   │   ├── DeviceRepositoryInterface.php
│   │   │   └── HouseholderRepositoryInterface.php
│   │   ├── DeviceRepository.php
│   │   └── HouseholderRepository.php
│   │
│   └── Providers/
│       ├── SmartLockServiceProvider.php  ← Bind services vào container
│       └── RepositoryServiceProvider.php ← Bind repositories vào container
│
├── config/
│   ├── smartlock.php                     ← Driver registry (provider → class mapping)
│   └── services.php                      ← API credentials per provider
│
├── database/
│   └── migrations/
│       ├── ..._create_iot_connections_table.php
│       ├── ..._create_devices_table.php
│       └── ..._create_smart_locks_table.php
│
└── routes/
    └── api.php                           ← Định nghĩa routes với prefix /smartlock/{provider}
```

---

## 4.2 Flow Xử Lý Request

### 4.2.1 Generic Request Flow

```
HTTP Request
    │
    ▼
Router (/api/smartlock/{provider}/...)
    │
    ▼
Middleware (auth:api → Laravel Passport)
    │
    ├─ [401] Token không hợp lệ → Response 401 Unauthorized
    │
    ▼
Controller (validate input qua FormRequest)
    │
    ├─ [422] Validation fail → Response 422 Unprocessable Entity
    │
    ▼
SmartLockFactory::make($provider)
    │
    ├─ [400] Provider không hợp lệ → Response 400 Bad Request
    │
    ▼
SmartLock Service Method (gọi provider API)
    │
    ├─ [Throw InvalidArgumentException] → Response 400
    ├─ [Provider API Error] → Response dựa trên status_code của provider
    │
    ▼
Repository Layer (persist/query DB)
    │
    ▼
Return Standardized Response
```

---

## 4.3 Luồng Tích Hợp TTLock API

### 4.3.1 Authentication Flow (One-time Setup)

```
Chủ trọ                    Laravel App               TTLock Cloud
    │                           │                          │
    │── POST /register-householder ─►                      │
    │                           │── POST /v3/user/register ►│
    │                           │◄── {username, errcode} ──│
    │                           │                          │
    │                           │ [lưu smartlock_account   │
    │                           │  vào householders.json]  │
    │◄── 201 Created ───────────│                          │
    │                           │                          │
    │── POST /connection/token ─►                          │
    │                           │── POST /oauth2/token ────►│
    │                           │◄── {access_token,        │
    │                           │     refresh_token,        │
    │                           │     expires_in} ─────────│
    │                           │                          │
    │                           │ [upsert iot_connections]  │
    │◄── 200 OK (token info) ───│                          │
```

### 4.3.2 Device Sync Flow

```
Chủ trọ                    Laravel App               TTLock Cloud
    │                           │                          │
    │── POST /devices/sync ─────►                          │
    │                           │ [lấy access_token        │
    │                           │  từ iot_connections]     │
    │                           │── GET /v3/lock/list ─────►│
    │                           │◄── {list: [{lockId,...}]}│
    │                           │                          │
    │                           │ [normalize từng lock]    │
    │                           │ [updateOrCreate devices] │
    │◄── 200 (synced devices) ──│                          │
```

### 4.3.3 Unlock Flow

```
Chủ trọ                    Laravel App               TTLock Cloud     TTLock Device
    │                           │                          │                │
    │── POST /devices/{id}/unlock►                         │                │
    │                           │ [findActiveDevice]       │                │
    │                           │ [findConnection]         │                │
    │                           │── POST /v3/lock/unlock ──►                │
    │                           │                          │── BLE/Gateway ─►
    │                           │                          │◄── ACK ────────│
    │                           │◄── {errcode: 0} ─────────│                │
    │◄── 200 (success) ─────────│                          │                │
```

### 4.3.4 Grant Access (eKey) Flow

```
System (Contract Event)    Laravel App               TTLock Cloud
    │                           │                          │
    │── grantAccess() ──────────►                          │
    │                           │ [validate connection,    │
    │                           │  device, contract]       │
    │                           │                          │
    │                           │ [normalize phone:        │
    │                           │  0xxx → +84xxx]          │
    │                           │                          │
    │                           │ [calc period:            │
    │                           │  start/end epoch ms]     │
    │                           │                          │
    │                           │── POST /v3/key/send ─────►│
    │                           │◄── {errcode:0, keyId:XX} │
    │                           │                          │
    │                           │ [lưu key_id vào          │
    │                           │  smart_locks table]      │
    │◄── Result ────────────────│                          │
```

---

## 4.4 Error Handling Flow

### 4.4.1 Cấu Trúc Response Chuẩn Hóa

Tất cả response từ service layer đều theo cấu trúc:

```php
// Success response từ service
return [
    'provider'    => 'ttlock',
    'action'      => 'unlock_device',
    'request'     => $payload,         // Payload đã gửi (debug)
    'response'    => $responseData,    // Raw response từ provider
    'status_code' => $response->status(),
    'success'     => $isSuccess,       // Boolean quyết định flow
];
```

### 4.4.2 Error Handling Strategy

```
Service Layer
    │
    ├─► InvalidArgumentException    → Lỗi validation input/config → HTTP 400
    │                                  (throw trực tiếp, bắt ở Controller)
    │
    ├─► Provider API Error          → Kiểm tra $result['success']
    │   ├─ errcode != 0             → Trả về errmsg của provider → HTTP 4xx
    │   └─ HTTP error từ provider   → Log + trả về lỗi chung → HTTP 400
    │
    └─► Network/Timeout Error       → Chưa xử lý (gap cần cải thiện)
```

**Hiện trạng exception handling tại controller:**
```php
try {
    $result = SmartLockFactory::make($provider)->unlockDevice($connection, $device);
} catch (InvalidArgumentException $exception) {
    return $this->sendError($exception->getMessage(), [], 400);
}

if (empty($result['success'])) {
    return $this->sendError(
        $result['response']['errmsg'] ?? 'Điều khiển thiết bị smart lock thất bại.',
        $result['response'] ?? [],
        (int)($result['status_code'] ?? 400)
    );
}
```

**Gap:** Chỉ catch `InvalidArgumentException`. Các exception network như `ConnectionException` (từ Guzzle) không được catch → sẽ bubble up thành HTTP 500.

---

## 4.5 Retry Strategy

**Hiện trạng:** Chưa implement retry.

**Đề xuất:**

```php
// Trong TTLockService, thêm retry wrapper
protected function withRetry(callable $fn, int $maxAttempts = 3): mixed
{
    $attempt = 0;
    do {
        try {
            return $fn();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $attempt++;
            if ($attempt >= $maxAttempts) throw $e;
            sleep(pow(2, $attempt)); // Exponential backoff: 2s, 4s
        }
    } while ($attempt < $maxAttempts);
}
```

**Lưu ý:** Không retry các lệnh có side effect như `unlock`, `grantAccess` vì có thể gây duplicate action. Chỉ retry các lệnh read như `listDevices`.

---

## 4.6 Queue & Event Strategy

**Hiện trạng:** Tất cả action đều synchronous trong request/response cycle.

**Vấn đề:** `grantAccess` và `revokeAccess` là các operation có thể delay và fail → block HTTP response.

**Đề xuất dùng Queue:**

```php
// Khi tạo hợp đồng → dispatch job thay vì gọi trực tiếp
GrantSmartLockAccess::dispatch($contract)->onQueue('smart-lock');

// Job class
class GrantSmartLockAccess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue;

    public $tries = 3;
    public $backoff = [30, 60, 120]; // seconds

    public function handle(SmartLockFactory $factory): void
    {
        $service = $factory->make($this->contract->device->provider);
        $service->grantAccess([...], $device);
    }
}
```

**Events đề xuất:**

```
ContractCreated  → Dispatch GrantSmartLockAccess job
ContractEnded    → Dispatch RevokeSmartLockAccess job
SmartLockGranted → Log, notify householder
SmartLockRevoked → Log, notify householder
```
