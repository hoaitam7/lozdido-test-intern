---

# 🎯 1. SPRINT GOAL

Xây dựng hệ thống quản lý phòng trọ có tích hợp Smart Lock
- Quản lý Block / Room / Customer / Contract
- Quản lý Device
- Tích hợp Smart Lock
- Demo được flow hoàn chỉnh
  
👉 Login
→ Tạo Block
→ Tạo Room
→ Tạo Contract
→ Tạo Customer
→ Cấp quyền Smart Lock
→ Thu hồi quyền

---
# 📦 2. SCOPE
## ✅ In Scope (FULL)
- Auth (Householder)
- Block
- Room
- Customer
- Contract
- Device
- Smart Lock (core flow)

## ❌ Out of Scope
- Optimization
- UI đẹp
- Performance tuning
  
---
# 📅 3. TIMELINE (3 WEEKS)
---
## 🗓 WEEK 1 – FOUNDATION + DATA MODEL
### 🎯 Goal:
Xây dựng nền tảng hệ thống + DB + Auth

### Tasks:
- Setup project (BE + FE)
- Setup Git workflow
- Auth (Register/Login)
- Migration + Model:
    - Householder
    - Block
    - Room
    - Customer
    - Contract
    - Device
    - SmartLock
- Define relationships:
    - Block → Room
    - Room → Customer
    - Contract → Customer
    - Device → Block/Room

### Output:
- DB hoàn chỉnh
- Login hoạt động

---
## 🗓 WEEK 2 – CORE BUSINESS LOGIC
### 🎯 Goal
Xây dựng logic chính
### Tasks
### Block / Room
- CRUD Block
- CRUD Room

### Customer
- Add customer vào room
- Remove customer (soft delete)

### Contract
- Create contract
- End contract

### Device
- Create device
- Assign device (block / room)

### Smart Lock (mock)
- Create account
- Grant access
- Revoke access

👉 Tạo service
- SmartLockService

### Output:
- API hoạt động (test bằng Postman)
- Flow backend hoàn chỉnh

---

## 🗓 WEEK 3 – FRONTEND + INTEGRATION
### 🎯 Goal
Kết nối UI + hoàn thiện flow

### Tasks
### UI
- Login page
- Block list + create
- Room list + create
- Room detail
- Customer management
- Contract create

### Integration
- Call API
- Handle state

### Smart Lock UI
- Button
    - Grant access
    - Revoke access
    - Disable

### Output
- Demo end-to-end:
    👉 Tạo contract → cấp quyền smart lock → revoke
---

# 🧩 4. TASK GROUPING
---

## 🔐 AUTH
- Register
- Login
- Middleware
---

## 🧱 BLOCK
- CRUD
- Assign device
---

## 🏠 ROOM
- CRUD
- Manage customer
---

## 👤 CUSTOMER
- Add / remove
- List by room
---

## 📄 CONTRACT
- Create
- End contract

---

## 🔌 DEVICE

- Create
- Assign
- Disable

---

## 🔐 SMART LOCK

- Create account
- Grant access
- Revoke access

---

## 🖥 FRONTEND

- Block UI
- Room UI
- Customer UI
- Contract UI
- Smart lock actions

---

# 👥 5. TEAM ASSIGNMENT

- Nghĩa
- Tâm

---

# 🧠 6. DEFINITION OF DONE

Task được coi là DONE khi:

- API hoạt động đúng
- Có validate
- Test bằng Postman hoặc UI
- Không crash

---

# ⚠️ 7. RISK & CONTROL

## 🔥 RISK:

- Scope quá lớn
- Intern không hiểu flow
- Smart lock khó

---

## ✅ CONTROL:

- Daily review
- Ưu tiên backend trước UI
- Smart lock tối thiểu cần kết nối được

---

# 🗣 8. DAILY STANDUP

- Hôm qua làm gì
- Hôm nay làm gì
- Block ở đâu

👉 Không ai được stuck > 1 ngày

---

# 🎬 9. DEMO CUỐI SPRINT

Phải demo được:

👉 Tạo Block

👉 Tạo Room

👉 Tạo Contract

👉 Thêm Customer

👉 Grant Smart Lock

👉 Revoke Smart Lock

---

# 🎯 10. SUCCESS CRITERIA

Sprint thành công khi:

- Flow smart lock hoạt động
- Backend logic đúng
- UI thao tác được
- Team hiểu toàn bộ hệ thống

---
