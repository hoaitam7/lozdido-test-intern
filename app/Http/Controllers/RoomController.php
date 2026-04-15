<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Http\Request;
use App\Http\Resources\RoomResource;

class RoomController extends Controller
{

    // protected $roomRepository;

    // function __construct(RoomRepositoryInterface $roomRepository)
    // {
    //     $this->roomRepository = $roomRepository;
    // }

    // public function store(StoreRoomRequest $request)
    // {
    //     $room = $this->roomRepository->create($request->validated());
    //     return response()->json([
    //         'message' => 'Tạo phòng và gán dịch vụ thành công',
    //         'data'    => new RoomResource($room)
    //     ], 201);
    // }
    // public function show($id)
    // {
    //     $room = $this->roomRepository->findWithDetails($id);
    //     if (!$room) {
    //         return response()->json([
    //             'message' => 'Phòng không tồn tại hoặc đã bị xóa.',
    //         ], 404);
    //     }
    //     return new RoomResource($room);
    // }

    // public function assignPriceItems(Request $request, $id)
    // {
    //     $data = $request->validate([
    //         'price_items' => 'array|nullable',
    //         'price_items.*' => 'exists:price_items,id',
    //     ]);
    //     $room = $this->roomRepository->assignPriceItems($id, $data['price_items']);
    //     if (is_null($room)) {
    //         return response()->json([
    //             'message' => 'Không thể gán price item cho phòng đã bị xóa.',
    //         ], 400);
    //     }
    //     if ($room === false) {
    //         return response()->json([
    //             'message' => 'Chỉ được gán price item khi phòng đang cho thuê.',
    //         ], 400);
    //     }
    //     return response()->json([
    //         'message' => 'Gán price items cho phòng thành công',
    //         'data' => new RoomResource($room)
    //     ], 200);
    // }

    // public function removePriceItems(Request $request, $id)
    // {
    //     $data = $request->validate([
    //         'price_items' => 'required|array|min:1',
    //         'price_items.*' => 'exists:price_items,id',
    //     ]);

    //     $room = $this->roomRepository->removePriceItems($id, $data['price_items']);
    //     if (is_null($room)) {
    //         return response()->json([
    //             'message' => 'Không thể gỡ price item cho phòng đã bị xóa.',
    //         ], 400);
    //     }
    //     if ($room === false) {
    //         return response()->json([
    //             'message' => 'Chỉ được gỡ price item khi phòng đang cho thuê.',
    //         ], 400);
    //     }

    //     return response()->json([
    //         'message' => 'Gỡ price items khỏi phòng thành công',
    //         'data' => new RoomResource($room)
    //     ], 200);
    // }

    // public function destroy($id)
    // {
    //     $result =  $this->roomRepository->delete($id);
    //     if ($result === false) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Phòng này đã được xóa trước đó hoặc không khả dụng.'
    //         ], 400); //bad request
    //     }
    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Xóa phòng thành công (Soft Delete)'
    //     ], 200);
    // }
}
