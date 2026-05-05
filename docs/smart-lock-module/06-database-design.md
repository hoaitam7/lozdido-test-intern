# Phần 6: Database Design

---

## 6.1 ERD (Entity Relationship Diagram)

```
householders
     │ 1
     │─── has many ──► iot_connections (1 per provider)
     │─── has many ──► blocks
     │─── has many ──► rooms
     │─── has many ──► devices
     │
blocks
     │ 1
     │─── has many ──► rooms
     │─── has many ──► devices (optional)
     │
rooms
     │ 1
     │─── has many ──► customers
     │─── has many ──► contracts
     │─── has many ──► devices (optional)
     │
devices
     │ 1
     │─── has many ──► smart_locks
     │
customers
     │ 1
     │─── has many ──► smart_locks
     │
contracts
     │ (room_id, customer_id, start_date, end_date)
     │ → trigger cấp/thu hồi eKey
```

---

## 6.2 Chi Tiết Các Bảng

### 6.2.1 Bảng `householders`

Đây là entity trung tâm của hệ thống — chủ trọ sở hữu toàn bộ tài nguyên.

```sql
CREATE TABLE householders (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email           VARCHAR(255) UNIQUE NOT NULL,
    password        VARCHAR(255) NOT NULL,         -- bcrypt hashed
    name            VARCHAR(255) NOT NULL,
    phone           VARCHAR(20) NULLABLE,
    status          ENUM('active', 'inactive') DEFAULT 'active',
    smartlock_account JSON NULLABLE,               -- ⚠️ Lưu credentials provider
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);
```

**`smartlock_account` — Cấu trúc JSON:**
```json
{
  "provider": "ttlock",
  "username": "owner@email.com",
  "password": "plaintext_password"  ← ⚠️ SECURITY ISSUE: cần encrypt
}
```

**Lưu ý bảo mật:** Field `smartlock_account` hiện lưu password dưới dạng plaintext trong JSON. Điều này cần thiết vì TTLock ROPC flow yêu cầu gửi lại password mỗi lần lấy token mới. **Phải encrypt field này trước khi lên production.**

---

### 6.2.2 Bảng `iot_connections`

Lưu trữ OAuth2 token per householder per provider.

```sql
CREATE TABLE iot_connections (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    householder_id  BIGINT UNSIGNED NOT NULL,
    provider        ENUM('tuya', 'ttlock') NOT NULL,
    access_token    TEXT NOT NULL,
    refresh_token   TEXT NULLABLE,
    expires_at      TIMESTAMP NULLABLE,
    provider_data   JSON NULLABLE,
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,

    UNIQUE KEY uq_householder_provider (householder_id, provider),
    FOREIGN KEY (householder_id) REFERENCES householders(id) ON DELETE CASCADE
);
```

**Field quan trọng:**

| Field | Ý nghĩa |
|-------|---------|
| `access_token` | OAuth2 token dùng cho mọi API call |
| `refresh_token` | Dùng để lấy access token mới khi hết hạn |
| `expires_at` | Thời điểm token hết hạn (tính từ `expires_in` seconds) |
| `provider_data` | Metadata từ provider (scope, token_type, v.v.) |

**Unique constraint** `(householder_id, provider)` đảm bảo mỗi chủ trọ chỉ có một kết nối per provider — dùng `updateOrCreate` khi lấy token mới.

---

### 6.2.3 Bảng `devices`

Lưu thiết bị smart lock đã được đồng bộ từ provider.

```sql
CREATE TABLE devices (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    householder_id  BIGINT UNSIGNED NOT NULL,
    block_id        BIGINT UNSIGNED NULLABLE,   -- Gán cho khu trọ
    room_id         BIGINT UNSIGNED NULLABLE,   -- Gán cho phòng cụ thể
    device_name     VARCHAR(100) NOT NULL,       -- Tên hiển thị
    provider        ENUM('tuya', 'ttlock') NOT NULL,
    lockId          VARCHAR(100) NOT NULL,       -- Provider device ID
    status          ENUM('active', 'disabled', 'deleted') DEFAULT 'active',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL,

    FOREIGN KEY (householder_id) REFERENCES householders(id) ON DELETE CASCADE,
    FOREIGN KEY (block_id)       REFERENCES blocks(id) ON DELETE SET NULL,
    FOREIGN KEY (room_id)        REFERENCES rooms(id) ON DELETE SET NULL
);
```

**Naming convention lưu ý:** `lockId` đang dùng camelCase (theo convention của TTLock API). Trong Laravel/PHP convention thường dùng snake_case (`lock_id`). Đây là compromise để dễ map với provider response nhưng có thể gây nhầm lẫn.

**Composite unique:** Nên thêm:
```sql
UNIQUE KEY uq_householder_provider_lockId (householder_id, provider, lockId)
```
để đảm bảo không duplicate khi sync.

---

### 6.2.4 Bảng `smart_locks`

Bảng ghi nhận quyền truy cập (eKey) đã được cấp cho khách thuê.

```sql
CREATE TABLE smart_locks (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    device_id   BIGINT UNSIGNED NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    unlock_type ENUM('password', 'fingerprint', 'card', 'ekey') NOT NULL,
    key_id      VARCHAR(255) NULLABLE,   -- TTLock keyId (để revoke/freeze)
    granted_at  TIMESTAMP NULLABLE,
    revoked_at  TIMESTAMP NULLABLE,
    status      ENUM('active', 'revoked', 'frozen') DEFAULT 'active',
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL,

    FOREIGN KEY (device_id)   REFERENCES devices(id)   ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);
```

**Field quan trọng:**

| Field | Ý nghĩa |
|-------|---------|
| `key_id` | `keyId` trả về từ TTLock `/v3/key/send` — dùng để `freeze`/`delete` sau này |
| `status` | `active` → `frozen` → `active` (freeze/unfreeze) hoặc `revoked` (delete) |
| `revoked_at` | Thời điểm thu hồi quyền — dùng cho audit |

---

### 6.2.5 Các Bảng Nghiệp Vụ Liên Quan

```sql
-- blocks: Khu/tòa nhà trọ
CREATE TABLE blocks (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    householder_id  BIGINT UNSIGNED NOT NULL,
    name            VARCHAR(255) NOT NULL,
    address         TEXT NULLABLE,
    status          ENUM('active', 'deleted') DEFAULT 'active',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);

-- rooms: Phòng trong một block
CREATE TABLE rooms (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    block_id        BIGINT UNSIGNED NOT NULL,
    householder_id  BIGINT UNSIGNED NOT NULL,
    room_number     VARCHAR(50) NOT NULL,
    floor           INT NULLABLE,
    area            DECIMAL(8,2) NULLABLE,
    price           DECIMAL(15,0) NULLABLE,
    limit           INT NULLABLE,          -- Số người tối đa
    status          ENUM('available', 'maintenance', 'occupied', 'deleted') DEFAULT 'available',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);

-- contracts: Hợp đồng thuê phòng
CREATE TABLE contracts (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id         BIGINT UNSIGNED NOT NULL,
    householder_id  BIGINT UNSIGNED NOT NULL,
    customer_id     BIGINT UNSIGNED NOT NULL,
    start_date      DATE NOT NULL,         -- Dùng cho TTLock startDate
    end_date        DATE NOT NULL,         -- Dùng cho TTLock endDate
    deposit         DECIMAL(15,0) NULLABLE,
    price           DECIMAL(15,0) NULLABLE,
    monthly_rent    DECIMAL(15,0) NULLABLE,
    status          ENUM('active', 'inactive') DEFAULT 'active',
    created_at      TIMESTAMP NULL,
    updated_at      TIMESTAMP NULL
);

-- customers: Khách thuê
CREATE TABLE customers (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_id     BIGINT UNSIGNED NULLABLE,
    contract_id BIGINT UNSIGNED NULLABLE,
    name        VARCHAR(255) NOT NULL,
    phone       VARCHAR(20) NULLABLE,      -- Dùng làm receiverUsername TTLock
    email       VARCHAR(255) NULLABLE,
    id_card     VARCHAR(50) NULLABLE,
    address     TEXT NULLABLE,
    notes       TEXT NULLABLE,
    status      ENUM('active', 'inactive', 'deleted') DEFAULT 'active',
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL
);
```

---

## 6.3 Index Strategy

```sql
-- iot_connections
UNIQUE idx_connection_householder_provider (householder_id, provider)

-- devices
INDEX idx_device_householder_provider (householder_id, provider)
INDEX idx_device_status (status)
-- Đề xuất thêm:
UNIQUE idx_device_lock_unique (householder_id, provider, lockId)

-- smart_locks
INDEX idx_smartlock_device (device_id)
INDEX idx_smartlock_customer (customer_id)
INDEX idx_smartlock_status (status)
INDEX idx_smartlock_key_id (key_id)   -- Để lookup khi freeze/revoke
```

---

## 6.4 Migration Structure Tham Khảo

```php
// Thứ tự migration quan trọng (dependency)
1. create_householders_table
2. add_smartlock_account_to_householders_table
3. create_blocks_table
4. create_rooms_table
5. create_customers_table
6. create_contracts_table
7. add_contract_id_to_customers_table
8. create_iot_connections_table    ← foreign key → householders
9. create_devices_table            ← foreign key → householders, blocks, rooms
10. create_smart_locks_table       ← foreign key → devices, customers
```

---

## 6.5 Dữ Liệu Quan Hệ Theo Luồng Nghiệp Vụ

```
Householder (chủ trọ)
    ├── smartlock_account = {provider: 'ttlock', username: '...', password: '...'}
    │
    ├── iot_connections [provider='ttlock']
    │   ├── access_token = 'eyJ...'
    │   └── expires_at = '2026-06-01 10:00:00'
    │
    ├── blocks → rooms → devices [lockId='12345678']
    │
    └── contracts [room_id, customer_id, start_date, end_date]
         └── triggers → smart_locks [device_id, customer_id, key_id='87654321']
```
