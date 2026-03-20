<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PriceItemController;
use App\Models\Room;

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

// Route::middleware('auth:api')->get('/user', function (Request $request) {
//     return $request->user();
// });


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/rooms/{id}', [RoomController::class, 'show'])->where('id', '[0-9]+');

Route::middleware('auth:sanctum')->group(function () {
    //Room routes
    Route::prefix('rooms')->group(function () {
        Route::post('', [RoomController::class, 'store']);
        Route::post('{id}/price-items', [RoomController::class, 'assignPriceItems'])->where('id', '[0-9]+');
        Route::delete('{id}/price-items', [RoomController::class, 'removePriceItems'])->where('id', '[0-9]+');
        Route::delete('{id}', [RoomController::class, 'destroy'])->where('id', '[0-9]+');
    });

    //Customer routes
    Route::post('/customers', [CustomerController::class, 'store']);

    //PriceItem routes
    Route::prefix('price-items')->group(function () {
        Route::get('', [PriceItemController::class, 'index']);
        Route::post('', [PriceItemController::class, 'store']);
        Route::delete('{id}', [PriceItemController::class, 'destroy'])->where('id', '[0-9]+');
    });
});
