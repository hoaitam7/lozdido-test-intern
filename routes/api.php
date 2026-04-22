<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SmartLockController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::get('profile', [AuthController::class, 'profile']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::prefix('smartlock')->group(function () {
        Route::post('{provider}/register-householder', [SmartLockController::class, 'registerHouseholder']);
        Route::put('{provider}/account', [SmartLockController::class, 'updateHouseholderAccount']);
        Route::post('{provider}/connection/token', [SmartLockController::class, 'getConnectionToken']);
    });

    Route::prefix('blocks')->group(function () {
        Route::get('/', [BlockController::class, 'index']);
        Route::post('/', [BlockController::class, 'store']);
        Route::get('{id}', [BlockController::class, 'show']);
        Route::put('{id}', [BlockController::class, 'update']);
        Route::delete('{id}', [BlockController::class, 'destroy']);
    });

    Route::prefix('rooms')->group(function () {
        Route::get('/', [RoomController::class, 'index']);
        Route::post('/', [RoomController::class, 'store']);
        Route::post('bulk', [RoomController::class, 'storeMany']);
        Route::get('{id}', [RoomController::class, 'show']);
        Route::put('{id}', [RoomController::class, 'update']);
        Route::delete('{id}', [RoomController::class, 'destroy']);

        Route::get('{roomId}/customers', [CustomerController::class, 'indexByRoom']);
        Route::post('{roomId}/customers', [CustomerController::class, 'store']);
    });

    Route::prefix('customers')->group(function () {
        Route::get('{id}', [CustomerController::class, 'show']);
        Route::put('{id}', [CustomerController::class, 'update']);
        Route::delete('{id}', [CustomerController::class, 'destroy']);
    });

    Route::prefix('contracts')->group(function () {
        Route::get('/', [ContractController::class, 'index']);
        Route::post('/', [ContractController::class, 'store']);
        Route::get('{id}', [ContractController::class, 'show']);
        Route::put('{id}/end', [ContractController::class, 'end']);
    });
});
