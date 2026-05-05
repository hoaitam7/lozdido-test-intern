# Tài Liệu Technical Design — Module Smart Lock Integration

**Dự án:** intern-iot-smart-lock  
**Framework:** Laravel 8 (PHP)  
**Provider hiện tại:** TTLock  
**Phiên bản tài liệu:** 1.0  
**Ngày tạo:** 04/05/2026  

---

## Mục Lục

| # | Tài liệu | Mô tả |
|---|----------|-------|
| 01 | [Tổng quan nghiệp vụ](./01-tong-quan-nghiep-vu.md) | Mục đích, bài toán, actors, use cases |
| 02 | [Phân tích yêu cầu chức năng](./02-yeu-cau-chuc-nang.md) | Liệt kê và mô tả các chức năng, ma trận tính năng |
| 03 | [Kiến trúc hệ thống](./03-kien-truc-he-thong.md) | Service layer, Interface pattern, Factory, DI, phân tích ưu nhược |
| 04 | [Thiết kế kỹ thuật chi tiết](./04-thiet-ke-ky-thuat.md) | Cấu trúc thư mục, request flow, integration flow, error handling, retry, queue |
| 05 | [Thiết kế class / interface](./05-thiet-ke-class-interface.md) | Interface contract, TTLockService, Factory, design patterns |
| 06 | [Database design](./06-database-design.md) | ERD, schema chi tiết, index strategy, migration order |
| 07 | [Security & Best Practices](./07-security-best-practices.md) | Token management, secret management, logging, exception handling |
| 08 | [Khả năng mở rộng](./08-kha-nang-mo-rong.md) | Hướng dẫn thêm provider, feature abstraction, multi-provider strategy |
| 09 | [Đề xuất cải tiến](./09-de-xuat-cai-tien.md) | Risk analysis, optimization, clean architecture, priority backlog |

---

## Tóm Tắt Kiến Trúc

```
HTTP Layer (Routes + Middleware: auth:api)
     ↓
Controller Layer (SmartLockController, DeviceController)
     ↓
SmartLockFactory::make($provider)
     ↓
SmartLockInterface (Contract)
     ├── TTLockService   [Production] → TTLock Cloud API
     └── TuyaService     [Stub/Future] → Tuya Cloud API
     
Config Registry: config/smartlock.php → drivers map
DI Container: SmartLockServiceProvider (singleton bindings)
Repository Layer: DeviceRepository, HouseholderRepository
```

---

## Các Quyết Định Kiến Trúc Quan Trọng (ADR)

| # | Quyết định | Lý do |
|---|-----------|-------|
| ADR-1 | `Service/` ở root level, không trong `app/Services/` | Tách biệt vendor integration khỏi app logic |
| ADR-2 | Factory resolve từ config, không hardcode trong code | Open/Closed Principle — thêm provider không sửa code |
| ADR-3 | Singleton cho tất cả service | Stateless service, config không đổi trong runtime |
| ADR-4 | `updateOrCreate` cho device sync | Idempotent operation — sync có thể chạy lại |
| ADR-5 | `upsert` iot_connections theo `(householder_id, provider)` | Mỗi chủ trọ chỉ có 1 token per provider |
| ADR-6 | Provider là `{provider}` path param trong URL | Dễ mở rộng — route `/smartlock/{provider}/...` dùng chung cho mọi provider |

---

## Các Điểm Cần Chú Ý Trước Production

> ⚠️ **CRITICAL:** `smartlock_account.password` đang lưu plaintext — phải encrypt trước khi deploy production.

> ⚠️ **HIGH:** Không có xử lý `ConnectionException` từ HTTP client — API timeout sẽ gây HTTP 500.

> ⚠️ **MEDIUM:** Access token không auto-refresh — sẽ expire mà không báo cho user.

---

## Tham Khảo API

| Provider | Base URL | Docs |
|----------|----------|------|
| TTLock | https://euapi.ttlock.com | https://open.ttlock.com |
| Tuya | https://openapi.tuyaus.com | https://developer.tuya.com |
