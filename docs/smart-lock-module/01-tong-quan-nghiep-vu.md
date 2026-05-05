# Tài liệu Technical Design — Module Smart Lock Integration
## Phần 1: Tổng Quan Nghiệp Vụ

**Phiên bản:** 1.0  
**Ngày tạo:** 04/05/2026  
**Tác giả:** Solution Architect Team  
**Trạng thái:** Draft  

---

## 1.1 Mục Đích Module Smart Lock

Module Smart Lock Integration là một layer trung gian (integration layer) trong hệ thống quản lý nhà trọ, có nhiệm vụ kết nối và điều phối giao tiếp giữa hệ thống nghiệp vụ nội bộ (Laravel backend) với các nhà cung cấp thiết bị khóa thông minh (Smart Lock Provider) bên ngoài thông qua Cloud API.

Mục tiêu cốt lõi:

- Cung cấp một abstraction layer thống nhất để hệ thống nội bộ **không phụ thuộc trực tiếp** vào bất kỳ vendor nào.
- Cho phép **chủ trọ (Householder)** kiểm soát và điều phối quyền truy cập vật lý vào phòng trọ thông qua ứng dụng.
- Tự động hóa việc **cấp phát và thu hồi quyền mở khóa** khi hợp đồng thuê phòng bắt đầu và kết thúc.
- Hỗ trợ **mở rộng sang nhiều provider** (TTLock, Tuya, v.v.) mà không làm thay đổi business logic lõi.

---

## 1.2 Bài Toán Cần Giải Quyết

### Bối cảnh nghiệp vụ

Trong mô hình kinh doanh nhà trọ truyền thống, chủ trọ thường gặp các vấn đề:

| Vấn đề | Hệ quả |
|--------|--------|
| Quản lý chìa khóa vật lý thủ công | Rủi ro mất chìa, sao chép trái phép |
| Không kiểm soát được giờ ra vào | Không theo dõi được lịch sử truy cập |
| Thu hồi quyền khi chấm dứt hợp đồng | Phải thay khóa tốn kém |
| Quản lý nhiều tòa nhà | Không thể giám sát tập trung |

### Giải pháp kỹ thuật

Hệ thống giải quyết bài toán trên bằng cách:

1. **Số hóa quyền truy cập** — Thay chìa vật lý bằng eKey số, quản lý hoàn toàn qua ứng dụng.
2. **Tự động hóa vòng đời truy cập** — Tự động cấp eKey khi ký hợp đồng, tự động thu hồi khi hợp đồng kết thúc.
3. **Điều khiển từ xa** — Chủ trọ có thể mở/khóa cửa từ xa qua smartphone.
4. **Tích hợp đa vendor** — Hỗ trợ nhiều loại thiết bị từ nhiều nhà cung cấp.

---

## 1.3 Vai Trò của TTLock Trong Hệ Thống

TTLock (ttlock.com) là nhà cung cấp phần cứng và Cloud API cho thiết bị khóa thông minh. Trong kiến trúc hiện tại:

```
[Laravel App] ──► [SmartLockInterface] ──► [TTLockService] ──► [TTLock Cloud API] ──► [TTLock Device]
```

**TTLock đóng vai trò:**
- **Cloud Provider**: Cung cấp REST API để quản lý thiết bị, người dùng và quyền truy cập.
- **Identity Provider**: Mỗi chủ trọ được đăng ký một tài khoản TTLock riêng, từ đó gắn với các khóa mà họ sở hữu.
- **Gateway**: Thiết bị gateway của TTLock nhận lệnh từ Cloud và relay đến khóa thông qua Bluetooth/Zigbee.

**Luồng xác thực TTLock:**
```
Householder Account (TTLock) ──► OAuth2 Access Token ──► Gọi API với quyền của tài khoản đó
```

**Quan trọng:** TTLock sử dụng mô hình **OAuth2 Resource Owner Password Credentials** (ROPC). Mỗi chủ trọ cần có tài khoản TTLock riêng, được đăng ký thông qua client credentials của ứng dụng.

---

## 1.4 Các Đối Tượng Liên Quan (Actors)

### Householder (Chủ trọ)
- Đăng ký tài khoản trên hệ thống
- Kết nối tài khoản TTLock của mình với hệ thống
- Quản lý block, phòng, hợp đồng
- Gán thiết bị khóa vào phòng/khu
- Điều khiển từ xa (mở/khóa cửa)

### Customer (Khách thuê)
- Nhận eKey để mở cửa trong thời gian hợp đồng
- Không cần tài khoản trực tiếp trên hệ thống — truy cập qua TTLock app với số điện thoại

### TTLock Cloud Service (Third-party)
- Cung cấp OAuth2 authentication
- Relay lệnh đến thiết bị vật lý
- Quản lý eKey và quyền truy cập

### System (Hệ thống)
- Tự động cấp eKey khi tạo hợp đồng
- Tự động thu hồi eKey khi kết thúc hợp đồng
- Lưu trữ trạng thái kết nối và thiết bị

---

## 1.5 Use Case Chính

### UC-01: Kết Nối Tài Khoản Smart Lock
```
Actor: Householder
Điều kiện: Đã đăng nhập vào hệ thống
Luồng chính:
  1. Chủ trọ đăng ký tài khoản TTLock (nếu chưa có) qua API /smartlock/{provider}/register-householder
  2. Hệ thống gọi TTLock API để tạo tài khoản
  3. Hệ thống lưu username/password TTLock vào cột smartlock_account của householder
  4. Chủ trọ lấy access token qua API /smartlock/{provider}/connection/token
  5. Hệ thống lưu token vào bảng iot_connections
```

### UC-02: Đồng Bộ Thiết Bị
```
Actor: Householder
Điều kiện: Đã có access token hợp lệ
Luồng chính:
  1. Chủ trọ gọi API /smartlock/{provider}/devices/sync
  2. Hệ thống gọi TTLock API lấy danh sách thiết bị
  3. Normalize dữ liệu về format chuẩn nội bộ
  4. Upsert vào bảng devices (updateOrCreate theo lockId)
  5. Trả về danh sách thiết bị đã đồng bộ
```

### UC-03: Gán Thiết Bị Vào Phòng
```
Actor: Householder
Điều kiện: Thiết bị đã được đồng bộ
Luồng chính:
  1. Chủ trọ gọi PUT /smartlock/{provider}/devices/{deviceId}/room
  2. Hệ thống kiểm tra thiết bị và phòng thuộc cùng chủ trọ
  3. Cập nhật room_id cho thiết bị
```

### UC-04: Cấp Quyền Truy Cập (eKey) Cho Khách Thuê
```
Actor: Hệ thống (tự động khi tạo hợp đồng)
Điều kiện: Thiết bị đã gán vào phòng, hợp đồng được ký
Luồng chính:
  1. Khi tạo hợp đồng, hệ thống gọi TTLockService::grantAccess()
  2. Tính toán thời gian hiệu lực từ start_date đến end_date của hợp đồng
  3. Gọi TTLock API /v3/key/send với số điện thoại khách thuê
  4. TTLock tạo eKey và gửi notification đến điện thoại khách thuê
  5. Hệ thống lưu key_id vào bảng smart_locks
```

### UC-05: Mở/Khóa Từ Xa
```
Actor: Householder
Điều kiện: Thiết bị hoạt động, có access token hợp lệ
Luồng chính:
  1. Chủ trọ gọi POST /smartlock/{provider}/devices/{deviceId}/unlock
  2. Hệ thống lấy connection (access token) từ DB
  3. Gọi TTLockService::unlockDevice() → TTLock API /v3/lock/unlock
  4. Thiết bị nhận lệnh qua gateway
```

### UC-06: Thu Hồi Quyền Truy Cập
```
Actor: Hệ thống (tự động khi kết thúc hợp đồng)
Điều kiện: Hợp đồng kết thúc, bản ghi smart_locks tồn tại
Luồng chính:
  1. Hệ thống gọi TTLockService::revokeAccess()
  2. Gọi TTLock API /v3/key/delete với key_id đã lưu
  3. Cập nhật status = 'revoked', revoked_at trong bảng smart_locks
```

### UC-07: Đóng Băng / Mở Đóng Băng eKey
```
Actor: Householder
Điều kiện: eKey đang active
Luồng chính:
  1. Chủ trọ gọi POST /smartlock/{provider}/keys/{keyId}/freeze
  2. Hệ thống gọi TTLockService::freezeKey()
  3. Khách thuê tạm thời không thể mở cửa
  4. Khi cần khôi phục, gọi POST /smartlock/{provider}/keys/{keyId}/unfreeze
```
