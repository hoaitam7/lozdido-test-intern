# Phần 2: Phân Tích Yêu Cầu Chức Năng

---

## 2.1 Danh Sách Chức Năng Theo Module

### 2.1.1 Quản Lý Tài Khoản Smart Lock (Account Management)

#### F-01: Đăng Ký Tài Khoản Provider

**Mô tả:** Chủ trọ đăng ký một tài khoản người dùng trên hệ thống của provider (TTLock). Tài khoản này là định danh để lấy OAuth2 token và thao tác với các thiết bị.

**Endpoint:** `POST /api/smartlock/{provider}/register-householder`

**Input:**
```json
{
  "username": "householder@email.com",
  "password": "plain_password"
}
```

**Xử lý:**
- Validate input qua `RegisterSmartLockAccountRequest`
- Gọi `SmartLockFactory::make($provider)->registerHouseholder()`
- Provider encode password theo chuẩn (TTLock: `md5(password)`)
- Lưu `smartlock_account` vào cột JSON của `householders`

**Output:** Thông tin tài khoản đã đăng ký và response từ provider

**Business Rule:**
- Mỗi householder chỉ có một tài khoản TTLock
- Username nên là email để đảm bảo uniqueness
- Password không được lưu dạng plaintext; hệ thống lưu plaintext tạm thời để dùng cho ROPC flow — **đây là điểm cần cải thiện bảo mật**

---

#### F-02: Cập Nhật Thông Tin Tài Khoản

**Mô tả:** Cho phép cập nhật username/password đã lưu của tài khoản smart lock khi householder đổi mật khẩu hoặc thay đổi tài khoản.

**Endpoint:** `PUT /api/smartlock/{provider}/account`

---

### 2.1.2 Quản Lý Kết Nối (Connection/Token Management)

#### F-03: Lấy và Lưu Access Token

**Mô tả:** Lấy OAuth2 access token từ provider bằng credentials đã lưu, sau đó persist vào bảng `iot_connections`.

**Endpoint:** `POST /api/smartlock/{provider}/connection/token`

**Logic xử lý TTLock:**
```
1. Đọc smartlock_account từ householder
2. Gọi TTLock OAuth2: POST /oauth2/token với username, password (md5), clientId, clientSecret
3. Nhận access_token, refresh_token, expires_in
4. upsert vào iot_connections (unique: householder_id + provider)
```

**Token lifecycle:**
- TTLock access token có thời hạn (expires_in tính bằng giây)
- Hệ thống hiện **chưa implement auto-refresh** — đây là gap cần xử lý

---

### 2.1.3 Quản Lý Thiết Bị (Device Management)

#### F-04: Đồng Bộ Thiết Bị Từ Provider

**Mô tả:** Kéo danh sách thiết bị từ Cloud của provider về và đồng bộ vào DB nội bộ theo cơ chế `updateOrCreate`.

**Endpoint:** `POST /api/smartlock/{provider}/devices/sync`

**Normalize flow:**
```
TTLock Response                       Internal Format
{lockId, lockAlias, lockName}  →  {provider, lockId, device_name}
```

**Business Rule:**
- Thiết bị được định danh bằng `lockId` của provider
- Nếu thiết bị đã tồn tại → update device_name, status
- Nếu mới → tạo mới và gán cho householder

---

#### F-05: Lấy Danh Sách Thiết Bị Nội Bộ

**Mô tả:** Lấy danh sách thiết bị từ DB nội bộ (không gọi provider API).

**Endpoint:** `GET /api/smartlock/{provider}/devices`

**Filter support:** `?status=active|disabled|deleted`

---

#### F-06: Gán Thiết Bị Vào Block/Room

**Mô tả:** Sau khi đồng bộ, chủ trọ gán thiết bị vào một block (khu trọ) hoặc một phòng cụ thể để hệ thống biết thiết bị nào kiểm soát cửa phòng nào.

**Endpoint:**
- `PUT /api/smartlock/{provider}/devices/{deviceId}/block`
- `PUT /api/smartlock/{provider}/devices/{deviceId}/room`

**Business Rule:**
- Mỗi thiết bị chỉ được gán vào một block **hoặc** một room, không cả hai
- Kiểm tra thiết bị chưa được gán trước đó

---

### 2.1.4 Điều Khiển Thiết Bị (Device Control)

#### F-07: Mở Khóa Từ Xa

**Mô tả:** Gửi lệnh mở khóa đến thiết bị thông qua Cloud API của provider.

**Endpoint:** `POST /api/smartlock/{provider}/devices/{deviceId}/unlock`

**TTLock flow:**
```
POST /v3/lock/unlock
Params: clientId, accessToken, lockId, date (epoch ms)
Response: {errcode: 0} → success
```

**Điều kiện:**
- Thiết bị phải có `status = active`
- Phải có `access_token` hợp lệ trong `iot_connections`
- Thiết bị phải thuộc chủ trọ đang đăng nhập (ownership check)

---

#### F-08: Khóa Từ Xa

**Mô tả:** Gửi lệnh khóa thiết bị qua Cloud API.

**Endpoint:** `POST /api/smartlock/{provider}/devices/{deviceId}/lock`

---

### 2.1.5 Quản Lý Quyền Truy Cập (Access/Key Management)

#### F-09: Cấp eKey Cho Khách Thuê

**Mô tả:** Gửi eKey cho khách thuê theo số điện thoại, với thời gian hiệu lực tương ứng thời hạn hợp đồng.

**TTLock API:** `POST /v3/key/send`

**Input đặc biệt:**
```php
// Normalize số điện thoại Việt Nam sang format quốc tế
$receiverUsername = preg_replace('/^0/', '+84', $customer->phone, 1);
```

**Business Rule:**
- eKey được giới hạn thời gian: `startDate` → `endDate` của hợp đồng
- `remoteEnable = 1`: luôn cho phép mở bằng app
- `createUser = 1`: TTLock tự tạo tài khoản nếu khách chưa có
- `keyId` trả về từ TTLock được lưu vào `smart_locks.key_id`

---

#### F-10: Thu Hồi eKey

**Mô tả:** Xóa eKey của khách thuê khỏi hệ thống TTLock.

**TTLock API:** `POST /v3/key/delete`

**Input:** `key_id` lấy từ bảng `smart_locks`

---

#### F-11: Đóng Băng eKey

**Mô tả:** Tạm thời vô hiệu hóa eKey mà không xóa (freeze). Dùng trong trường hợp khách vi phạm hoặc chủ trọ muốn hạn chế tạm thời.

**Endpoint:** `POST /api/smartlock/{provider}/keys/{keyId}/freeze`

**TTLock API:** `POST /v3/key/freeze`

---

#### F-12: Mở Đóng Băng eKey

**Mô tả:** Khôi phục lại quyền truy cập đã bị đóng băng.

**Endpoint:** `POST /api/smartlock/{provider}/keys/{keyId}/unfreeze`

---

### 2.1.6 Logging & Tracking

#### F-13: Ghi Log Hành Động Smart Lock

**Hiện trạng:** Hệ thống sử dụng `Log::info()` để ghi log các action quan trọng:

```php
Log::info('TTLock grant access response', ['response' => $responseData]);
Log::info('TTLock delete key response', ['response' => $responseData]);
Log::info('Normalized receiver username for TTLock eKey', [...]);
Log::info('Calculated access period for TTLock eKey', [...]);
```

**Gap hiện tại:**
- Không có bảng audit log riêng cho smart lock actions
- Không ghi log khi unlock/lock thành công
- Không có correlation ID để trace một request xuyên suốt

**Đề xuất:** Xem chi tiết tại Phần 9 — Đề xuất cải tiến.

---

## 2.2 Ma Trận Tính Năng Theo Actor

| Chức năng | Householder | System (Auto) | Admin |
|-----------|:-----------:|:-------------:|:-----:|
| Đăng ký TK smart lock | ✓ | | |
| Lấy access token | ✓ | | |
| Đồng bộ thiết bị | ✓ | | |
| Gán thiết bị vào phòng | ✓ | | |
| Mở/Khóa từ xa | ✓ | | |
| Cấp eKey cho khách | | ✓ (khi tạo HĐ) | |
| Thu hồi eKey | | ✓ (khi kết thúc HĐ) | |
| Đóng băng eKey | ✓ | | |

---

## 2.3 Yêu Cầu Phi Chức Năng

| Yêu cầu | Mô tả | Mức độ |
|---------|-------|--------|
| **Reliability** | Xử lý lỗi từ provider API không làm crash hệ thống | Bắt buộc |
| **Security** | Token không lộ trong response/log | Bắt buộc |
| **Scalability** | Dễ dàng thêm provider mới | Bắt buộc |
| **Observability** | Log đủ để debug khi có sự cố | Quan trọng |
| **Idempotency** | Đồng bộ thiết bị có thể chạy lại nhiều lần | Quan trọng |
| **Latency** | API unlock phải phản hồi < 5 giây | Quan trọng |
