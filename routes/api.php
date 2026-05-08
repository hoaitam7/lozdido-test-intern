<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SmartLockController;
use Illuminate\Support\Facades\Route;

// Đăng ký tài khoản chủ trọ.
Route::post('register', [AuthController::class, 'register']);

// Đăng nhập tài khoản chủ trọ.
Route::post('login', [AuthController::class, 'login']);

// Nhóm API yêu cầu đăng nhập bằng access token.
Route::middleware('auth:api')->group(function () {
    // Lấy thông tin tài khoản đang đăng nhập.
    Route::get('profile', [AuthController::class, 'profile']);

    // Đăng xuất tài khoản hiện tại.
    Route::post('logout', [AuthController::class, 'logout']);

    // Nhóm API xử lý tài khoản/kết nối smart lock theo từng provider như TTLock, Tuya.
    Route::prefix('smartlock')->group(function () {
        // Đăng ký tài khoản smart lock và lưu access token, không lưu credential vào householder.
        Route::post('{provider}/register-householder', [SmartLockController::class, 'registerHouseholder']);

        // Chủ trọ cung cấp username/password tạm thời để đồng bộ access token.
        Route::post('{provider}/sync-token', [SmartLockController::class, 'getConnectionToken']);

        // Lấy danh sách thiết bị từ provider để chủ trọ chọn trước khi đồng bộ vào DB nội bộ.
        Route::post('{provider}/devices/discover', [DeviceController::class, 'discover']);
        // Chỉ đồng bộ các thiết bị được chủ trọ chọn vào DB nội bộ.
        Route::post('{provider}/devices/sync-selected', [DeviceController::class, 'syncSelected']);

        // Lấy danh sách thiết bị đã đồng bộ trong DB nội bộ.
        Route::get('{provider}/devices', [DeviceController::class, 'index']);

        // Gán thiết bị smart lock đã đồng bộ vào một block của chủ trọ.
        Route::put('{provider}/devices/{deviceId}/block', [DeviceController::class, 'assignBlock']);

        // Mở khóa thiết bị smart lock.
        Route::post('{provider}/devices/{deviceId}/unlock', [SmartLockController::class, 'unlock']);

        // Khóa thiết bị smart lock.
        Route::post('{provider}/devices/{deviceId}/lock', [SmartLockController::class, 'lock']);

        // Tạo passcode tạm thời cho chủ trọ trên một thiết bị smart lock.
        Route::post('{provider}/devices/{deviceId}/passcodes/temporary', [SmartLockController::class, 'grantHouseholderPasscode']);

        // Khóa quyền ekey của khách thuê.
        Route::post('{provider}/keys/{keyId}/freeze', [SmartLockController::class, 'freezeKey']);

        // Mở khóa quyền ekey của khách thuê.
        Route::post('{provider}/keys/{keyId}/unfreeze', [SmartLockController::class, 'unfreezeKey']);

        // Gán thiết bị smart lock đã đồng bộ vào một room của chủ trọ.

        Route::put('{provider}/devices/{deviceId}/room', [DeviceController::class, 'assignRoom']);
        // Khóa quyền thẻ của khách thuê.
        Route::post('{provider}/cards/{smartLockId}/freeze', [SmartLockController::class, 'freezeCard']);
        // Mở khóa quyền thẻ của khách thuê.
        Route::post('{provider}/cards/{smartLockId}/unfreeze', [SmartLockController::class, 'unfreezeCard']);
    });

    // Nhóm API quản lý block/nhà/khu trọ.
    Route::prefix('blocks')->group(function () {
        // Lấy danh sách block của chủ trọ.
        Route::get('/', [BlockController::class, 'index']);

        // Tạo block mới.
        Route::post('/', [BlockController::class, 'store']);

        // Lấy chi tiết một block.
        Route::get('{id}', [BlockController::class, 'show']);

        // Cập nhật thông tin block.
        Route::put('{id}', [BlockController::class, 'update']);

        // Xóa mềm block.
        Route::delete('{id}', [BlockController::class, 'destroy']);
    });

    // Nhóm API quản lý phòng.
    Route::prefix('rooms')->group(function () {
        // Lấy danh sách phòng, có thể lọc theo block.
        Route::get('/', [RoomController::class, 'index']);

        // Tạo một phòng mới.
        Route::post('/', [RoomController::class, 'store']);

        // Tạo nhiều phòng cùng lúc.
        Route::post('bulk', [RoomController::class, 'storeMany']);

        // Lấy chi tiết một phòng.
        Route::get('{id}', [RoomController::class, 'show']);

        // Cập nhật thông tin phòng.
        Route::put('{id}', [RoomController::class, 'update']);

        // Xóa mềm phòng.
        Route::delete('{id}', [RoomController::class, 'destroy']);

        // Lấy danh sách khách thuê trong một phòng.
        Route::get('{roomId}/customers', [CustomerController::class, 'indexByRoom']);

        // Thêm khách thuê vào một phòng.
        Route::post('{roomId}/customers', [CustomerController::class, 'store']);
    });

    // Nhóm API quản lý khách thuê.
    Route::prefix('customers')->group(function () {
        // Lấy chi tiết một khách thuê.
        Route::get('{id}', [CustomerController::class, 'show']);

        // Cập nhật thông tin khách thuê.
        Route::put('{id}', [CustomerController::class, 'update']);

        // Xóa mềm khách thuê.
        Route::delete('{id}', [CustomerController::class, 'destroy']);
    });

    // Nhóm API quản lý hợp đồng.
    Route::prefix('contracts')->group(function () {
        // Lấy danh sách hợp đồng của chủ trọ.
        Route::get('/', [ContractController::class, 'index']);

        // Tạo hợp đồng mới.
        Route::post('/', [ContractController::class, 'store']);

        // Lấy chi tiết một hợp đồng.
        Route::get('{id}', [ContractController::class, 'show']);

        // Kết thúc hợp đồng đang còn hiệu lực.
        Route::put('{id}/end', [ContractController::class, 'end']);
    });
});
