# 🚀 TASK BREAKDOWN (Verion 1)

---

# 🎯 SPRINT GOAL

Xây dựng hệ thống quản lý nhà cho thuê + tích hợp Smart Lock (TTLock & Tuya)

---

# 👥 TEAM

* 👨‍💻 Nghĩa → TTLock
* 👨‍💻 Tâm → Tuya

---

# ⚙️ NGUYÊN TẮC

* Smart Lock phải đi qua Service (không gọi trực tiếp API)
* Cả 2 hệ dùng chung flow
* Không hardcode theo từng hệ

---

# 🧱 1. TASK CHUNG (BẮT BUỘC LÀM TRƯỚC)

---

## 🔗 C1: Design DB & Relation

### Task:

* Vẽ ERD
* Define relation:

  * Block → Room
  * Room → Customer
  * Contract → Customer
  * Device → Block/Room
  * SmartLock → Customer + Device

### Output:

* ERD thống nhất (review bởi lead)

---

## 🔗 C2: Define SmartLock Interface

### Task:

* Tạo interface:

```php
interface SmartLockService {
    public function createAccount($customer);
    public function grantAccess($customer, $device);
    public function revokeAccess($customer, $device);
}
```

---

## 🔗 C3: SmartLock Factory (QUAN TRỌNG)

### Task:

* Tạo class chọn service theo device:

```php
SmartLockFactory::make($device_type)
```

---

---

## 🔗 C4: Define API response format

```json
{
  "success": true,
  "data": {},
  "message": ""
}
```

---

## 🔗 C5: Base Exception Handling

* 404
* Validation error
* System error

---

---

# 👨‍💻 NGHĨA – TTLOCK + CORE FLOW

---

## 🧱 A1: Block CRUD

* Create
* List
* Update
* Delete (soft delete)

---

## 🏠 A2: Room CRUD

* Create
* List by block
* Update
* Delete

---

## 📄 A3: Contract

### Create:

* Tạo contract
* Gán room
* Gán customer

### End:

* Update status
* Trigger revoke smart lock

---

## 🔐 A4: TTLock Service

* Call API TTLock
* Map response
* Handle error

---

## 🔗 A5: Integrate TTLock

* Khi create contract → grantAccess
* Khi remove customer → revokeAccess
* Khi end contract → revoke tất cả

---

## 🧪 A6: Test TTLock Flow

* Mock trước nếu chưa có API
* Test riêng TTLock flow

---

## 🖥️ A7: UI

* Block list
* Room list
* Contract create

---

---

# 👨‍💻 TÂM – TUYA + USER + DEVICE

---

## 👤 B1: Customer

* Add customer vào room
* Remove (soft delete)
* List by room

---

## 🔌 B2: Device

* Create device
* Assign device:

  * Block
  * Room
* Disable device

---

## 🔐 B3: Tuya Service

* Call API Tuya
* Map response
* Handle error

---

## 🔗 B4: Integrate Tuya

* Same flow như TTLock

---

## 🧪 B5: Test Tuya Flow

* Mock trước nếu cần
* Test riêng Tuya

---

## 🖥️ B6: UI

* Customer management
* Device UI
* Smart lock actions

---

---

# 🤝 TASK KẾT NỐI (CỰC KỲ QUAN TRỌNG)

---

## 🔗 I1: Smart Lock Selection

```php
$service = SmartLockFactory::make($device->type);
```

---

## 🔗 I2: Smart Lock Mapping

### Task:

* Tạo bảng mapping:

  * customer_id
  * device_id
  * status (active/inactive)

---

## 🔗 I3: Hook vào Business Flow

### Khi tạo contract:

* Loop customers → grantAccess

### Khi remove customer:

* revokeAccess

### Khi end contract:

* revoke all

---

## 🔗 I4: Room Status Logic

* Room = empty / rented
* Update theo contract

---

## 🔗 I5: Integration Test (BẮT BUỘC)

### Test flow:

1. Login
2. Create block
3. Create room
4. Assign device
5. Create contract
6. Add customer
7. Grant access
8. Revoke access

---

---

# 📅 TIMELINE

---

## 🗓 WEEK 1

* DB + Auth
* Block + Room
* Customer + Device
* SmartLock interface + factory

---

## 🗓 WEEK 2

* Contract
* TTLock service
* Tuya service
* Backend integration

---

## 🗓 WEEK 3

* UI
* Integration
* Fix bug
* Demo

---

---

# ⚠️ RISK

* Smart lock API khác nhau
* Sai timing grant/revoke
* Hardcode logic

---

# ✅ CONTROL

* Daily review code
* Review service layer
* Test flow mỗi ngày

---

---

# 🎯 DONE CRITERIA

* Demo được:

  * TTLock flow
  * Tuya flow
* Có thể switch theo device
* Không hardcode
* Code clean + có structure

---
