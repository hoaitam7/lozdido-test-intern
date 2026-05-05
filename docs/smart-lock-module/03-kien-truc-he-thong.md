# Phần 3: Kiến Trúc Hệ Thống

---

## 3.1 Tổng Quan Kiến Trúc

Hệ thống áp dụng kiến trúc **Layered Architecture** kết hợp **Interface-based Provider Pattern** cho tầng tích hợp bên ngoài.

```
┌─────────────────────────────────────────────────────────────┐
│                     HTTP Request Layer                       │
│              (Laravel Router + Middleware)                    │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                    Controller Layer                          │
│        SmartLockController | DeviceController               │
│   (Validate → Orchestrate → Format Response)                │
└──────────────────────────┬──────────────────────────────────┘
                           │
         ┌─────────────────┼──────────────────┐
         │                 │                  │
┌────────▼──────┐ ┌────────▼──────┐ ┌────────▼──────┐
│  SmartLock    │ │  Repository   │ │   Eloquent    │
│  Factory      │ │  Layer        │ │   Models      │
│  (Service     │ │  (DB Access   │ │   (DB Schema) │
│   Resolution) │ │   Abstraction)│ │               │
└────────┬──────┘ └───────────────┘ └───────────────┘
         │
┌────────▼─────────────────────────────────────────────────────┐
│               SmartLockInterface (Contract Layer)             │
├────────────────────────┬─────────────────────────────────────┤
│   TTLockService        │   TuyaService (Stub)                │
│   (Production Ready)   │   (Future Implementation)           │
└────────────────────────┴────────────────────────┬────────────┘
                                                   │
                                    ┌──────────────▼────────────┐
                                    │   External Provider API    │
                                    │   TTLock Cloud / Tuya API  │
                                    └────────────────────────────┘
```

---

## 3.2 Service Layer

### 3.2.1 Service Layer Nằm Ngoài `app/`

**Quyết định thiết kế quan trọng:** Toàn bộ service logic cho smart lock được đặt trong thư mục `Service/` ở **root level của project**, không phải trong `app/Services/`.

```
/Service
├── Interfaces/
│   └── SmartLockInterface.php   ← Contract chung
├── TTLockService.php            ← Implementation thực tế
├── SmartLockFactory.php         ← Factory/Resolver
└── TuyaService.php              ← Stub cho provider tương lai
```

**Lý do cho quyết định này:**

| Lý do | Phân tích |
|-------|-----------|
| Tách biệt rõ ràng với app code | Service vendor integration không phụ thuộc cụ thể vào Laravel internals |
| Dễ tái sử dụng hoặc trích xuất | Có thể đóng gói thành package độc lập |
| Không bị mix với app business logic | `app/` chỉ chứa Laravel-specific code |

**Trade-off:**
- Phải config PSR-4 autoload thêm trong `composer.json`
- Convention khác với Laravel default (có thể gây nhầm lẫn cho developer mới)

---

### 3.2.2 Cấu Hình Autoload

```json
// composer.json
{
  "autoload": {
    "psr-4": {
      "App\\": "app/",
      "Service\\": "Service/"   ← Custom namespace mapping
    }
  }
}
```

---

## 3.3 Interface-Based Architecture

### 3.3.1 Contract Layer

```php
// Service/Interfaces/SmartLockInterface.php
interface SmartLockInterface
{
    public function registerHouseholder(array $data): array;
    public function getAccessToken($owner): array;
    public function listDevices($connection): array;
    public function unlockDevice($connection, $device): array;
    public function lockDevice($connection, $device): array;
    public function freezeKey($connection, int $keyId): array;
    public function unfreezeKey($connection, int $keyId): array;
    public function createAccount($customer);
    public function grantAccess($customer, $device);
    public function revokeAccess($customer, $device);
}
```

**Nhận xét kiến trúc:** Interface hiện tại sử dụng `mixed` type cho nhiều tham số (`$connection`, `$device`, `$owner`). Điều này linh hoạt nhưng mất đi type safety. Xem đề xuất cải tiến tại Phần 9.

---

### 3.3.2 Provider Implementation

```
SmartLockInterface
       │
       ├── TTLockService   (Production — fully implemented)
       └── TuyaService     (Stub — all methods return 501 Not Implemented)
```

Mỗi provider có **config riêng** được inject qua constructor:

```php
// TTLockService
public function __construct(array $config = [])
{
    $this->config = $config;  // ['base_url', 'client_id', 'client_secret']
}
```

---

## 3.4 Factory Pattern — SmartLockFactory

### 3.4.1 Cơ Chế Hoạt Động

`SmartLockFactory` là điểm trung gian duy nhất để resolve service theo provider. Controllers và các layer khác không bao giờ khởi tạo service trực tiếp.

```php
// Cách dùng từ controller
$service = SmartLockFactory::make('ttlock');  // → TTLockService
$service = SmartLockFactory::make('tuya');    // → TuyaService
$service = SmartLockFactory::make('unknown'); // → InvalidArgumentException
```

### 3.4.2 Resolution Flow

```
SmartLockFactory::make('ttlock')
    └── resolve('ttlock')
         ├── config('smartlock.drivers.ttlock')  → "Service\TTLockService"
         ├── $app->make($serviceClass)            → Instance từ Container (singleton)
         └── instanceof SmartLockInterface check  → Throw nếu không hợp lệ
```

### 3.4.3 Config-Based Driver Registry

```php
// config/smartlock.php
return [
    'default' => env('SMARTLOCK_DEFAULT', 'ttlock'),
    'drivers' => [
        'ttlock' => Service\TTLockService::class,
        'tuya'   => Service\TuyaService::class,
        // 'yale'  => Service\YaleService::class,  ← Thêm provider mới = 1 dòng
    ],
];
```

**Ưu điểm:** Thêm provider mới không cần sửa code Factory — chỉ thêm vào config.

---

## 3.5 Service Container & Dependency Injection

### 3.5.1 SmartLockServiceProvider

```php
class SmartLockServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Đăng ký từng service với config tương ứng
        $this->app->singleton(TTLockService::class, function () {
            return new TTLockService(config('services.ttlock'));
        });

        $this->app->singleton(TuyaService::class, function () {
            return new TuyaService(config('services.tuya'));
        });

        // Factory nhận $app để resolve từ Container
        $this->app->singleton(SmartLockFactory::class, function ($app) {
            return new SmartLockFactory($app);
        });
    }
}
```

**Singleton pattern** được dùng vì:
- Config không thay đổi trong runtime
- Service không có mutable state (stateless HTTP calls)
- Tiết kiệm chi phí khởi tạo

### 3.5.2 Repository DI

Tương tự, tất cả Repository được bind qua `RepositoryServiceProvider`:

```php
$this->app->bind(
    DeviceRepositoryInterface::class,
    DeviceRepository::class
);
```

Các Controller nhận Repository qua constructor injection — không gọi model trực tiếp:

```php
class SmartLockController extends Controller
{
    public function __construct(
        HouseholderRepositoryInterface $householderRepository,
        DeviceRepositoryInterface $deviceRepository
    ) { ... }
}
```

---

## 3.6 Phân Tích Ưu/Nhược Điểm Kiến Trúc Hiện Tại

### Ưu Điểm

| Ưu điểm | Chi tiết |
|---------|----------|
| **Open/Closed Principle** | Thêm provider mới không sửa code cũ — chỉ tạo class mới + config |
| **Testability** | Interface cho phép mock service trong unit test |
| **Separation of Concerns** | Controller không biết gì về TTLock internals |
| **Config-driven** | Driver được cấu hình qua `.env`, không hard-code |
| **Singleton efficiency** | Service khởi tạo một lần per request lifecycle |
| **Repository pattern** | DB access được abstract, dễ thay đổi ORM sau này |

### Nhược Điểm

| Nhược điểm | Mức độ | Hướng xử lý |
|-----------|--------|-------------|
| **Mixed type signatures** | Trung bình | Dùng DTO/Value Object thay `mixed` |
| **Không auto-refresh token** | Cao | Implement token refresh middleware/job |
| **Password lưu plaintext** | Cao | Encrypt `smartlock_account` field |
| **No audit log table** | Trung bình | Thêm bảng `smart_lock_logs` |
| **Tight coupling với Model** | Trung bình | TTLockService import `IotConnection`, `Device` trực tiếp |
| **No retry strategy** | Trung bình | Implement retry với exponential backoff |

---

## 3.7 Scalability Strategy

### Horizontal Provider Scaling
```
Thêm provider mới (ví dụ: Yale):
1. Tạo Service/YaleService.php implements SmartLockInterface
2. Thêm 'yale' => Service\YaleService::class vào config/smartlock.php
3. Đăng ký singleton trong SmartLockServiceProvider
4. Không cần sửa bất kỳ controller hay factory nào
```

### Vertical Feature Scaling
```
Thêm tính năng mới (ví dụ: passcode management):
1. Thêm method vào SmartLockInterface
2. Implement trong TTLockService, TuyaService (stub)
3. Không ảnh hưởng đến các provider khác
```

### Database Scaling
```
Bảng iot_connections có unique index (householder_id, provider)
→ Partitioning by provider khi dữ liệu lớn
```
