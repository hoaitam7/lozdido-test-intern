# Phần 9: Đề Xuất Cải Tiến

---

## 9.1 Rủi Ro Kiến Trúc Hiện Tại

### 9.1.1 [HIGH] Password Plaintext Trong Database

**Vấn đề:** `householders.smartlock_account` lưu password TTLock dưới dạng JSON plaintext.

**Rủi ro:** SQL injection, DB backup leak, insider threat.

**Hành động:** Encrypt field trước khi lên staging/production.

```php
// Giải pháp: Custom cast với encryption
// app/Casts/EncryptedJson.php
namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Support\Facades\Crypt;

class EncryptedJson implements CastsAttributes
{
    public function get($model, $key, $value, $attributes): mixed
    {
        return $value ? json_decode(Crypt::decrypt($value), true) : null;
    }

    public function set($model, $key, $value, $attributes): mixed
    {
        return $value ? Crypt::encrypt(json_encode($value)) : null;
    }
}

// Trong Householder model:
protected $casts = [
    'smartlock_account' => EncryptedJson::class,  // Thay 'array'
];
```

---

### 9.1.2 [HIGH] Không Xử Lý Token Expiry

**Vấn đề:** `expires_at` được lưu nhưng không bao giờ được check trước khi gọi API.

**Hậu quả:** TTLock trả lỗi `401` hoặc `errcode != 0` → không rõ nguyên nhân.

**Giải pháp: Middleware tự động refresh token**

```php
// app/Http/Middleware/EnsureSmartLockTokenFresh.php
class EnsureSmartLockTokenFresh
{
    public function handle(Request $request, Closure $next, string $provider)
    {
        $householder = $request->user();
        $connection  = IotConnection::where('householder_id', $householder->id)
                          ->where('provider', $provider)
                          ->first();

        if ($connection && $connection->expires_at && now()->isAfter($connection->expires_at)) {
            try {
                $service = SmartLockFactory::make($provider);
                $result  = $service->getAccessToken($householder);

                if ($result['success']) {
                    $connection->update([
                        'access_token' => $result['response']['access_token'],
                        'expires_at'   => now()->addSeconds($result['response']['expires_in']),
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to refresh smart lock token', ['provider' => $provider]);
            }
        }

        return $next($request);
    }
}
```

---

### 9.1.3 [MEDIUM] ENUM Columns Cản Trở Mở Rộng Provider

**Vấn đề:** `devices.provider` và `iot_connections.provider` dùng `ENUM('tuya', 'ttlock')`.

**Hậu quả:** Thêm provider mới cần `ALTER TABLE` — operation lock table trong MySQL.

**Giải pháp:** Chuyển sang `VARCHAR`:

```php
// Migration
$table->string('provider', 50)->default('ttlock');

// Thêm check constraint thay ENUM
$table->index('provider');  // Để query nhanh
```

---

### 9.1.4 [MEDIUM] TTLockService Phụ Thuộc Trực Tiếp Vào Model

**Vấn đề:**

```php
// TTLockService.php import Models trực tiếp
use App\Models\Householder;
use App\Models\IotConnection;
use App\Models\Device;
```

**Hậu quả:** Service layer (trong namespace `Service\`) phụ thuộc vào `App\Models\` — tight coupling giữa hai layer.

**Giải pháp ngắn hạn:** Dùng interface hoặc DTO:

```php
// Thay vì type hint Model, dùng interface
public function unlockDevice($connection, $device): array
// $connection có thể implement HasAccessToken interface
// $device có thể implement HasLockId interface

interface HasAccessToken {
    public function getAccessToken(): string;
}

interface HasLockId {
    public function getLockId(): string;
}
```

---

### 9.1.5 [MEDIUM] Không Có Network Error Handling

**Vấn đề:** `Http::asForm()->post()` ném `ConnectionException` khi timeout nhưng không được catch.

**Giải pháp:**

```php
// Wrap tất cả HTTP calls trong TTLockService
protected function callApi(string $method, string $endpoint, array $payload): array
{
    try {
        $response = Http::timeout(10)
            ->retry(2, 500)  // 2 lần, cách 500ms — chỉ cho read operations
            ->asForm()
            ->$method(rtrim($this->config['base_url'], '/') . $endpoint, $payload);

        return [
            'response'    => $response->json() ?? [],
            'status_code' => $response->status(),
            'http_success' => $response->successful(),
        ];
    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        Log::error('TTLock API connection failed', [
            'endpoint' => $endpoint,
            'error'    => $e->getMessage(),
        ]);

        return [
            'response'    => ['errmsg' => 'Không thể kết nối đến TTLock Cloud.'],
            'status_code' => 503,
            'http_success' => false,
        ];
    }
}
```

---

## 9.2 Tối Ưu Hóa

### 9.2.1 Tách `findConnection()` Khỏi `DeviceRepository`

**Hiện tại:** `DeviceRepository::findConnection()` xử lý cả `IotConnection` — không đúng responsibility.

**Đề xuất:**

```php
// app/Repositories/Interfaces/IotConnectionRepositoryInterface.php
interface IotConnectionRepositoryInterface
{
    public function findByHouseholderAndProvider(int $householderId, string $provider): ?IotConnection;
    public function upsert(int $householderId, string $provider, array $data): IotConnection;
}
```

### 9.2.2 Chuẩn Hóa Response Contract

Thay vì trả về mảng tự do, dùng Value Object:

```php
// Service/ValueObjects/SmartLockResult.php
final class SmartLockResult
{
    private function __construct(
        public readonly string  $provider,
        public readonly string  $action,
        public readonly bool    $success,
        public readonly array   $response,
        public readonly int     $statusCode,
        public readonly ?array  $request = null,
    ) {}

    public static function success(string $provider, string $action, array $response, array $request = []): self
    {
        return new self(
            provider:   $provider,
            action:     $action,
            success:    true,
            response:   $response,
            statusCode: 200,
            request:    $request,
        );
    }

    public static function failure(string $provider, string $action, array $response, int $statusCode, array $request = []): self
    {
        return new self(
            provider:   $provider,
            action:     $action,
            success:    false,
            response:   $response,
            statusCode: $statusCode,
            request:    $request,
        );
    }
}

// Interface trả về Value Object thay vì array
interface SmartLockInterface
{
    public function unlockDevice($connection, $device): SmartLockResult;
    // ...
}
```

### 9.2.3 Event-Driven Architecture Cho Side Effects

```
Hiện tại:
ContractController::store()
    → Gọi trực tiếp TTLockService::grantAccess()
    → Block HTTP response

Đề xuất:
ContractController::store()
    → Dispatch event ContractCreated
    → Listener: SmartLockAccessListener
        → Dispatch job: GrantSmartLockAccess (queue)
    → HTTP trả về ngay (non-blocking)
```

---

## 9.3 Định Hướng Clean Architecture / Domain-Driven Design

### 9.3.1 Phân Tích Khả Thi

Với quy mô hiện tại (intern project + 1 provider), **không nên áp dụng full DDD** vì:
- Over-engineering cho bài toán đơn giản
- Tăng độ phức tạp không cần thiết
- Khó onboard developer mới

Tuy nhiên, có thể áp dụng **một số concept DDD** để tăng chất lượng code:

### 9.3.2 Value Objects Nên Áp Dụng

```
Concept DDD              Áp dụng vào project
─────────────────────────────────────────────
Value Object        →   SmartLockResult, SmartLockAccount, AccessPeriod
Entity              →   Device, Householder (đã có, dùng Eloquent Model)
Repository          →   DeviceRepository (đã có)
Domain Service      →   SmartLockFactory (đã có, gần đúng)
Application Service →   SmartLockController (partial — nên tách thêm)
```

### 9.3.3 Application Service Layer (Đề Xuất)

Hiện tại Controller làm quá nhiều việc: validate → resolve service → gọi API → persist → format response. Nên tách ra Application Service:

```
SmartLockController
    └── SmartLockAppService (Application Layer)
            ├── Inject: SmartLockFactory, DeviceRepository, HouseholderRepository
            ├── registerHouseholder(RegisterSmartLockDTO $dto): SmartLockResult
            ├── getConnectionToken(string $provider, Householder $householder): IotConnection
            ├── unlockDevice(UnlockDeviceDTO $dto): SmartLockResult
            └── grantAccess(GrantAccessDTO $dto): SmartLock
```

Controller chỉ còn nhiệm vụ: Validate HTTP input → Gọi AppService → Format HTTP response.

---

## 9.4 Conventions Đề Xuất Cho Team

### 9.4.1 Naming Conventions

| Loại | Convention | Ví dụ |
|------|-----------|-------|
| Service class | `{Provider}Service` | `TTLockService`, `TuyaService` |
| Interface | `{Domain}Interface` | `SmartLockInterface` |
| Factory | `{Domain}Factory` | `SmartLockFactory` |
| Job | `{Verb}{Noun}` | `GrantSmartLockAccess`, `RevokeSmartLockAccess` |
| Event | `{Noun}{PastTense}` | `SmartLockAccessGranted` |
| DTO | `{Verb}{Noun}DTO` | `UnlockDeviceDTO`, `GrantAccessDTO` |

### 9.4.2 Response Structure Convention

Mọi method trong SmartLockInterface phải trả về array với cấu trúc cố định:

```php
// ✅ Chuẩn
return [
    'provider'    => 'ttlock',       // Required: tên provider
    'action'      => 'unlock_device',// Required: tên action
    'success'     => true/false,     // Required: kết quả
    'request'     => $payload,       // Optional: payload đã gửi
    'response'    => $responseData,  // Required: raw response
    'status_code' => 200,           // Required: HTTP status của provider
    'devices'     => [],             // Provider-specific: chỉ có trong listDevices
];

// ❌ Không chuẩn
return ['ok' => true, 'data' => [...], 'msg' => 'done'];
```

### 9.4.3 Error Propagation Convention

```
Service Layer: Throw InvalidArgumentException cho lỗi input/config
Controller Layer: Catch và convert sang HTTP response
Never: Swallow exception silently (không catch rồi return false)
Always: Log trước khi throw hoặc return failure
```

---

## 9.5 Tóm Tắt Priority Backlog

| Priority | Item | Effort | Impact |
|----------|------|--------|--------|
| 🔴 Ngay | Encrypt `smartlock_account.password` | Medium | Critical security |
| 🔴 Ngay | Catch `ConnectionException` trong Service | Small | Prevent 500 errors |
| 🟡 Soon | Implement token auto-refresh | Medium | UX improvement |
| 🟡 Soon | Tách `IotConnectionRepository` | Small | Code quality |
| 🟡 Soon | Thêm audit log table | Medium | Observability |
| 🟢 Later | Chuyển ENUM → VARCHAR cho provider | Medium | Scalability |
| 🟢 Later | Queue cho grantAccess/revokeAccess | Medium | Reliability |
| 🟢 Later | Introduce SmartLockResult Value Object | Large | Type safety |
| 🟢 Later | Application Service Layer | Large | Clean architecture |
| 🟢 Later | Rate limiting cho unlock/lock endpoints | Small | Security |
