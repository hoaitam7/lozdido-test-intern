<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PriceItemController;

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

Route::middleware('auth:sanctum')->group(function () {
    //Room routes
    Route::get('/rooms/{id}', [RoomController::class, 'show']);
    Route::post('/rooms', [RoomController::class, 'store']);
    Route::post('/rooms/{id}/price-items', [RoomController::class, 'assignPriceItems']);
    Route::delete('/rooms/{id}/price-items', [RoomController::class, 'removePriceItems']);
    Route::delete('/rooms/{id}', [RoomController::class, 'destroy']);

    //Customer routes
    Route::post('/customers', [CustomerController::class, 'store']);

    //PriceItem routes
    Route::get('/price-items', [PriceItemController::class, 'index']);
    Route::post('/price-items', [PriceItemController::class, 'store']);
    Route::delete('/price-items/{id}', [PriceItemController::class, 'destroy']);
});
