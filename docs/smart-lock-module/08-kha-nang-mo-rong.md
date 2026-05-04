# Phần 8: Khả Năng Mở Rộng Tương Lai

---

## 8.1 Kiến Trúc Hiện Tại Hỗ Trợ Mở Rộng Như Thế Nào

Hệ thống được thiết kế với **Open/Closed Principle** làm nền tảng — mở để mở rộng, đóng để sửa đổi. Cụ thể, việc thêm một provider mới **không yêu cầu sửa bất kỳ dòng code hiện có nào** trong Factory, Controller hay Router.

### Hiện Trạng Multi-Provider

```
SmartLockInterface
├── TTLockService   ✅ Production-ready
└── TuyaService     🔲 Stub (201 Not Implemented) — sẵn sàng implement
```

Provider `TuyaService` đã được chuẩn bị như một **scaffolding stub**, tất cả method đều trả về status 501 với message `TODO`. Điều này giúp:
1. Hệ thống không crash khi call với provider `tuya`
2. Developer biết chính xác cần implement gì
3. Route và Factory đã sẵn sàng — chỉ cần fill implementation

---

## 8.2 Hướng Dẫn Thêm Provider Mới

Giả sử cần tích hợp **Yale Smart Lock:**

### Bước 1: Tạo Service Class

```php
// Service/YaleService.php
namespace Service;

use Service\Interfaces\SmartLockInterface;

class YaleService implements SmartLockInterface
{
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    public function registerHouseholder(array $data): array
    {
        // Implement Yale-specific registration flow
        // Yale dùng API key thay vì OAuth2 ROPC
    }

    public function getAccessToken($owner): array
    {
        // Yale dùng API key — có thể không cần flow này
        // Return static "connection" từ config
    }

    public function listDevices($connection): array
    {
        // GET https://api.yale.com/v1/devices
    }

    public function unlockDevice($connection, $device): array
    {
        // POST https://api.yale.com/v1/devices/{id}/unlock
    }

    // ... Implement tất cả methods còn lại
}
```

### Bước 2: Đăng Ký Credentials

```php
// config/services.php
'yale' => [
    'base_url'   => env('YALE_BASE_URL', 'https://api.yale.com'),
    'api_key'    => env('YALE_API_KEY'),
    'api_secret' => env('YALE_API_SECRET'),
],
```

### Bước 3: Đăng Ký Driver Trong Config

```php
// config/smartlock.php
return [
    'drivers' => [
        'ttlock' => Service\TTLockService::class,
        'tuya'   => Service\TuyaService::class,
        'yale'   => Service\YaleService::class,   // ← Thêm 1 dòng
    ],
];
```

### Bước 4: Đăng Ký Singleton Trong Provider

```php
// app/Providers/SmartLockServiceProvider.php
$this->app->singleton(YaleService::class, function () {
    return new YaleService(config('services.yale'));
});
```

### Bước 5: Thêm Vào Migration Nếu Cần

```php
// Nếu provider chỉ dùng trong enum fields
// Cần migration để thêm 'yale' vào ENUM
Schema::table('devices', function (Blueprint $table) {
    $table->enum('provider', ['tuya', 'ttlock', 'yale'])->change();
});
Schema::table('iot_connections', function (Blueprint $table) {
    $table->enum('provider', ['tuya', 'ttlock', 'yale'])->change();
});
```

**Nhận xét:** Việc dùng `ENUM` trong MySQL là một **anti-pattern** khi cần mở rộng provider vì mỗi lần thêm provider phải ALTER TABLE. Xem đề xuất chuyển sang `VARCHAR` ở Phần 9.

---

## 8.3 Điểm Cần Abstract Thêm

### 8.3.1 Provider-Specific Response Format

Hiện tại TTLockService check success bằng:
```php
$isSuccess = $response->successful()
    && isset($responseData['errcode'])
    && (int) $responseData['errcode'] === 0;
```

Mỗi provider có cách xác định success khác nhau. Khi có nhiều provider, mỗi service sẽ có logic check riêng — **không chuẩn hóa**.

**Đề xuất:** Abstract response handling:

```php
// Service/Contracts/ProviderResponse.php
class ProviderResponse
{
    public function __construct(
        public readonly bool  $success,
        public readonly array $data,
        public readonly int   $statusCode,
        public readonly ?string $errorMessage = null
    ) {}

    public static function fromTTLock(Response $response): self
    {
        $data = $response->json() ?? [];
        return new self(
            success:    $response->successful() && ((int)($data['errcode'] ?? -1)) === 0,
            data:       $data,
            statusCode: $response->status(),
            errorMessage: $data['errmsg'] ?? null
        );
    }

    public static function fromTuya(Response $response): self { ... }
}
```

### 8.3.2 Token Refresh Abstract

```php
// Service/Contracts/TokenRefreshable.php
interface TokenRefreshable
{
    public function refreshToken(IotConnection $connection): array;
    public function isTokenExpired(IotConnection $connection): bool;
}

// TTLockService implements TokenRefreshable
class TTLockService implements SmartLockInterface, TokenRefreshable
{
    public function isTokenExpired(IotConnection $connection): bool
    {
        return $connection->expires_at && now()->isAfter($connection->expires_at);
    }

    public function refreshToken(IotConnection $connection): array
    {
        // TTLock: Dùng refresh_token để lấy access_token mới
        // POST /oauth2/token với grant_type=refresh_token
    }
}
```

### 8.3.3 Device Normalization Abstract

```php
// Service/Contracts/DeviceNormalizer.php
interface DeviceNormalizer
{
    /**
     * Chuyển đổi raw device data từ provider sang format nội bộ chuẩn.
     */
    public function normalize(array $rawDevice): ?array;
}

// Normalized format bắt buộc
// ['provider' => string, 'lockId' => string, 'device_name' => string]
```

---

## 8.4 Multi-Provider Strategy

### 8.4.1 Kịch Bản: Một Phòng Có Nhiều Loại Khóa

Trong tương lai, một phòng có thể có cả khóa TTLock (cửa chính) và khóa Tuya (két sắt). Kiến trúc hiện tại hỗ trợ điều này vì:

```
rooms (1) ──► devices (many)
                 ├── device {provider: 'ttlock', lockId: '111'}  → Cửa chính
                 └── device {provider: 'tuya',   lockId: '222'}  → Két sắt
```

Mỗi thiết bị độc lập về provider → không conflict.

### 8.4.2 Kịch Bản: Unified Dashboard

Khi admin cần xem tổng quan tất cả thiết bị từ mọi provider:

```php
// Service/SmartLockAggregator.php (tương lai)
class SmartLockAggregator
{
    public function listAllDevices(Householder $householder): Collection
    {
        $enabledProviders = array_keys(config('smartlock.drivers'));

        return collect($enabledProviders)->flatMap(function ($provider) use ($householder) {
            $connection = $householder->iotConnections()->where('provider', $provider)->first();
            if (!$connection) return collect([]);

            try {
                $result = SmartLockFactory::make($provider)->listDevices($connection);
                return collect($result['devices'] ?? []);
            } catch (\Exception $e) {
                Log::warning("Failed to fetch devices from {$provider}", ['error' => $e->getMessage()]);
                return collect([]);
            }
        });
    }
}
```

### 8.4.3 Provider Feature Matrix

Khi có nhiều provider, các provider có thể không hỗ trợ tất cả tính năng. Cần có feature matrix:

```php
// config/smartlock.php
'drivers' => [
    'ttlock' => [
        'class'    => Service\TTLockService::class,
        'features' => ['register', 'token', 'list', 'unlock', 'lock', 'ekey', 'freeze'],
    ],
    'tuya' => [
        'class'    => Service\TuyaService::class,
        'features' => ['list', 'unlock', 'lock'],  // Tuya không hỗ trợ eKey
    ],
],
```

```php
// Trong Controller, kiểm tra trước khi gọi
if (!SmartLockFactory::supports($provider, 'ekey')) {
    return $this->sendError('Provider không hỗ trợ tính năng eKey.', [], 422);
}
```
