# Smart Lock Architecture

Controller
 → SmartLockService
 → TTLockService / TuyaService
 → External API

## Rule
- Không gọi trực tiếp TTLock/Tuya trong controller
- Phải đi qua service
