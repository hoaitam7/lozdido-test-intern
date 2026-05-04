# Phần 7: Security & Best Practices

---

## 7.1 Token Management

### 7.1.1 Laravel Passport (App-level Auth)

Hệ thống sử dụng **Laravel Passport** cho xác thực householder:

```
Householder login → POST /api/login
→ Passport phát Personal Access Token
→ Lưu ở client (Authorization: Bearer <token>)
→ Middleware auth:api verify token mỗi request
```

**Best practices đang áp dụng:**
- `auth:api` middleware bảo vệ tất cả routes cần xác thực
- Token không lưu trong DB của ứng dụng (Passport quản lý)

### 7.1.2 TTLock OAuth2 Token (Provider-level Auth)

```
TTLock Access Token:
├── Lưu trong: iot_connections.access_token (TEXT field)
├── Dùng cho: Mọi API call đến TTLock Cloud
├── Hết hạn: expires_at (tính từ expires_in seconds)
└── Refresh: refresh_token (chưa implement)
```

**Gap bảo mật hiện tại:**

| Issue | Rủi ro | Giải pháp |
|-------|--------|-----------|
| Access token lưu plaintext | Nếu DB bị lộ, token bị lấy ngay | Encrypt at rest |
| Không kiểm tra `expires_at` | Token hết hạn → API fail không rõ lý do | Middleware check token validity |
| Không auto-refresh | Token expire → householder phải thủ công | Implement refresh flow |
| Không revoke khi logout | Old token vẫn valid trên TTLock | Gọi TTLock revoke API khi logout |

### 7.1.3 Đề Xuất Token Encryption

```php
// Trong model IotConnection, thêm custom accessor/mutator
protected function setAccessTokenAttribute(string $value): void
{
    $this->attributes['access_token'] = encrypt($value);
}

protected function getAccessTokenAttribute(?string $value): ?string
{
    return $value ? decrypt($value) : null;
}
```

---

## 7.2 Secret Management

### 7.2.1 Hiện Trạng

```php
// config/services.php — credentials từ .env
'ttlock' => [
    'base_url'      => env('TTLOCK_BASE_URL', 'https://euapi.ttlock.com'),
    'client_id'     => env('TTLOCK_CLIENT_ID'),
    'client_secret' => env('TTLOCK_CLIENT_SECRET'),
],
```

**Thực hành tốt đang làm:**
- Không hard-code credentials trong source code
- Dùng `.env` file (được gitignore)
- Cung cấp `.env.example` làm template

**Cần cải thiện:**
- Production nên dùng Secret Manager (AWS Secrets Manager, HashiCorp Vault) thay `.env` file
- Không commit `.env` vào Git (cần confirm trong CI/CD pipeline)

### 7.2.2 `smartlock_account` — Vấn Đề Nghiêm Trọng

```php
// Householder model
protected $fillable = ['email', 'password', 'name', 'phone', 'status', 'smartlock_account'];

protected $casts = [
    'smartlock_account' => 'array',  // Lưu JSON, bao gồm password TTLock
];
```

**Hiện tại:** Password TTLock của chủ trọ lưu plaintext trong JSON column.

**Lý do phải lưu plaintext:** TTLock sử dụng ROPC grant type — mỗi lần lấy token mới cần gửi username + md5(password). Không thể reverse bcrypt để lấy lại password gốc.

**Giải pháp kiến trúc:**

```php
// Option 1: Symmetric encryption (AES-256)
// Lưu: encrypt($password)
// Đọc: decrypt($encryptedPassword) → truyền vào md5()

// Trong SmartLockController hoặc Householder model:
use Illuminate\Support\Facades\Crypt;

protected function getSmartLockPasswordForApi(): string
{
    $account = $this->smartlock_account;
    return md5(Crypt::decrypt($account['password']));
}
```

```php
// Option 2: Tách biệt lưu trữ — dùng encrypted column riêng
// Sử dụng package: ankurk91/eloquent-json-cast với encryption
```

---

## 7.3 API Security

### 7.3.1 Xác Thực & Phân Quyền

```
Mọi request đến /api/smartlock/* đều phải qua:
1. Middleware auth:api → Kiểm tra Bearer token
2. Ownership check trong Controller/Repository → Householder chỉ thao tác device/room của mình
```

**Ownership check trong DeviceRepository:**
```php
public function findActiveDevice(int $deviceId, int $householderId, string $provider)
{
    return Device::where('id', $deviceId)
        ->where('householder_id', $householderId)  // ← CRITICAL: ownership check
        ->where('provider', $provider)
        ->where('status', Device::STATUS_ACTIVE)
        ->first();
}
```

### 7.3.2 Input Validation

```php
// RegisterSmartLockAccountRequest.php
class RegisterSmartLockAccountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }
}
```

**Best practice cần áp dụng thêm:**
- Validate `provider` parameter trong route — hiện tại chỉ check trong `SmartLockFactory` (throw exception sau khi request đã qua)
- Nên thêm custom middleware hoặc route constraint để validate provider sớm hơn

### 7.3.3 Rate Limiting

**Chưa implement.** Đề xuất thêm rate limiting cho các endpoint nhạy cảm:

```php
// routes/api.php
Route::middleware(['auth:api', 'throttle:unlock,10,1'])  // 10 lần/phút
    ->post('{provider}/devices/{deviceId}/unlock', [SmartLockController::class, 'unlock']);
```

---

## 7.4 Logging

### 7.4.1 Hiện Trạng

```php
// TTLockService.php — log ở các điểm quan trọng
Log::info('TTLock grant access response', ['response' => $responseData]);
Log::info('TTLock delete key response', ['response' => $responseData]);
Log::info('Normalized receiver username for TTLock eKey', [
    'original'   => $customer->phone,
    'normalized' => $receiverUsername
]);
```

**Điểm chưa được log:**
- Unlock/lock device (success và failure)
- Đồng bộ thiết bị
- Token refresh
- Connection/network errors

### 7.4.2 Logging Strategy Đề Xuất

```php
// Log levels:
// info  → Hoạt động bình thường (grant, revoke, sync)
// warning → Bất thường nhưng có thể recover (token sắp hết hạn)
// error → Lỗi nghiệp vụ (provider trả errcode != 0)
// critical → Lỗi hệ thống (network timeout, config missing)

// Structured log format
Log::info('smart_lock.unlock', [
    'householder_id' => $householder->id,
    'device_id'      => $device->id,
    'provider'       => 'ttlock',
    'lock_id'        => $device->lockId,
    'success'        => $result['success'],
    'errcode'        => $result['response']['errcode'] ?? null,
]);
```

### 7.4.3 Audit Log Table (Đề Xuất)

```sql
CREATE TABLE smart_lock_audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    householder_id  BIGINT UNSIGNED NULLABLE,
    device_id       BIGINT UNSIGNED NULLABLE,
    customer_id     BIGINT UNSIGNED NULLABLE,
    provider        VARCHAR(50) NOT NULL,
    action          VARCHAR(100) NOT NULL,    -- 'unlock', 'lock', 'grant', 'revoke', etc.
    status          ENUM('success', 'failure') NOT NULL,
    request_data    JSON NULLABLE,            -- Payload đã gửi (không lưu token)
    response_data   JSON NULLABLE,            -- Response từ provider
    error_message   TEXT NULLABLE,
    ip_address      VARCHAR(45) NULLABLE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_householder (householder_id),
    INDEX idx_audit_device (device_id),
    INDEX idx_audit_action (action),
    INDEX idx_audit_created_at (created_at)
);
```

---

## 7.5 Exception Handling

### 7.5.1 Hiện Trạng

```php
// Controllers catch InvalidArgumentException
try {
    $result = SmartLockFactory::make($provider)->unlockDevice($connection, $device);
} catch (InvalidArgumentException $exception) {
    return $this->sendError($exception->getMessage(), [], 400);
}
```

**Gap:** Chỉ catch `InvalidArgumentException`. Các lỗi khác không được handle:

| Exception không được catch | Hậu quả |
|---------------------------|---------|
| `ConnectionException` (Guzzle timeout) | HTTP 500 với stack trace |
| `RequestException` | HTTP 500 |
| `JsonException` (parse lỗi) | HTTP 500 |

### 7.5.2 Đề Xuất Cấu Trúc Exception

```php
// Tạo custom exception hierarchy
namespace App\Exceptions\SmartLock;

class SmartLockException extends RuntimeException {}
class ProviderConnectionException extends SmartLockException {}  // Network error
class ProviderAuthException extends SmartLockException {}        // Token invalid
class DeviceOperationException extends SmartLockException {}     // Lock/unlock fail
class InvalidProviderException extends SmartLockException {}     // Unknown provider
```

---

## 7.6 Validation Best Practices

### 7.6.1 Provider Validation

```php
// Hiện tại validation provider xảy ra MUỘN (trong Factory)
// Đề xuất: Validate SỚM trong middleware hoặc FormRequest

class ValidSmartLockProvider
{
    public function handle(Request $request, Closure $next)
    {
        $validProviders = array_keys(config('smartlock.drivers', []));
        if (!in_array($request->route('provider'), $validProviders)) {
            return response()->json(['message' => 'Unsupported provider'], 400);
        }
        return $next($request);
    }
}
```

### 7.6.2 Payload Validation Trong Service

```php
// TTLockService - validation tập trung trong buildXxxPayload()
protected function buildLockOperationPayload($connection, $device): array
{
    if (!$connection instanceof IotConnection || empty($connection->access_token)) {
        throw new InvalidArgumentException('TTLock connection token not found.');
    }

    if (!$device instanceof Device || empty($device->lockId)) {
        throw new InvalidArgumentException('TTLock device lockId not found.');
    }
    // ...
}
```

**Đây là pattern tốt** — validation xảy ra sát với nơi dữ liệu được dùng, giúp lỗi có context rõ ràng.
