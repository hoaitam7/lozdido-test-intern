<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoomRequest;
use App\Repositories\Interfaces\RoomRepositoryInterface;
use Illuminate\Http\Request;
use App\Http\Resources\RoomResource;

class RoomController extends Controller
{

    protected $roomRepository;

    function __construct(RoomRepositoryInterface $roomRepository)
    {
        $this->roomRepository = $roomRepository;
    }

    public function store(StoreRoomRequest $request)
    {
        $room = $this->roomRepository->create($request->validated());
        return response()->json([
            'message' => 'Tạo phòng và gán dịch vụ thành công',
            'data'    => new RoomResource($room)
        ], 201);
    }
    public function show($id)
    {
        $room = $this->roomRepository->findWithDetails($id);
        return new RoomResource($room);
    }
    public function destroy($id)
    {
        $result =  $this->roomRepository->delete($id);
        if ($result === false) {
            return response()->json([
                'success' => false,
                'message' => 'Phòng này đã được xóa trước đó hoặc không khả dụng.'
            ], 400); //bad request
        }
        return response()->json([
            'success' => true,
            'message' => 'Xóa phòng thành công (Soft Delete)'
        ], 200);
    }
}
