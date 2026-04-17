<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SmartLockController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);


Route::middleware('auth:api')->group(function () {
    Route::get('profile', [AuthController::class, 'profile']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Dùng tính năng khóa thông minh từ ttlock
    Route::post('smartlock/{provider}/register-householder', [SmartLockController::class, 'registerHouseholder']);

    // Thêm các api về blocks 
    Route::prefix('blocks')->group(function () {
        Route::get('/', [BlockController::class, 'index']);
        Route::post('/', [BlockController::class, 'store']);
        Route::get('{id}', [BlockController::class, 'show']);
        Route::put('{id}', [BlockController::class, 'update']);
        Route::delete('{id}', [BlockController::class, 'destroy']);
    });

    // Thêm các api về rooms 
    Route::prefix('rooms')->group(function () {
        Route::get('/', [RoomController::class, 'index']);
        Route::post('/', [RoomController::class, 'store']);
        Route::post('bulk', [RoomController::class, 'storeMany']);
        Route::get('{id}', [RoomController::class, 'show']);
        Route::put('{id}', [RoomController::class, 'update']);
        Route::delete('{id}', [RoomController::class, 'destroy']);
    });
});
